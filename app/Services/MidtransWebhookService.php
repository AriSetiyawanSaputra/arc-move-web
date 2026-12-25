<?php

namespace App\Services;

use App\Mail\OrderFulfilledMail;
use App\Models\License;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class MidtransWebhookService
{
    public function __construct(
        private readonly MidtransService $midtransService,
        private readonly LicenseKeyGenerator $licenseKeyGenerator,
    ) {}

    /**
     * Proses notifikasi webhook Midtrans secara idempoten dan aman.
     *
     * @param  array<string, mixed>  $payload
     * @return array{status_code: int, payload: array<string, mixed>}
     */
    public function handle(array $payload): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if (! $this->midtransService->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            if ($orderId !== '' && Order::query()->where('order_code', $orderId)->exists()) {
                $statusPayload = $this->midtransService->getTransactionStatus($orderId);

                if ($statusPayload !== null && (string) ($statusPayload['order_id'] ?? '') === $orderId) {
                    Log::warning('Midtrans webhook signature mismatch; verified via Core Status API.', [
                        'order_code' => $orderId,
                    ]);

                    return $this->processVerifiedPayload($statusPayload, 'webhook_status_api');
                }
            }

            Log::warning('Midtrans webhook rejected: invalid signature.', [
                'order_code' => $orderId,
                'status_code' => $statusCode,
                'gross_amount' => $grossAmount,
            ]);

            return [
                'status_code' => Response::HTTP_FORBIDDEN,
                'payload' => [
                    'status' => 'error',
                    'code' => 'INVALID_SIGNATURE',
                    'message' => 'Signature webhook Midtrans tidak valid.',
                ],
            ];
        }

        return $this->processVerifiedPayload($payload, 'webhook');
    }

    /**
     * Sinkronkan status order langsung dari Midtrans Core Status API (server-to-server)
     * sebagai fallback aman ketika webhook terlambat, terblokir firewall hosting, atau di lokal.
     */
    public function syncOrderStatus(
        Order $order,
        int $throttleSeconds = 5,
        bool $requireSnapToken = true,
        bool $onlyWhenPending = true,
    ): Order {
        if ($onlyWhenPending && ! $order->isPending()) {
            return $order;
        }

        if ($requireSnapToken && empty($order->midtrans_snap_token)) {
            return $order;
        }

        if ($throttleSeconds > 0) {
            $cacheKey = "midtrans:status-sync:{$order->id}";
            if (! Cache::add($cacheKey, true, now()->addSeconds($throttleSeconds))) {
                return $order;
            }
        }

        $statusPayload = $this->midtransService->getTransactionStatus($order->order_code);
        if ($statusPayload === null) {
            return $order;
        }

        $returnedOrderId = (string) ($statusPayload['order_id'] ?? '');
        if ($returnedOrderId !== $order->order_code) {
            Log::warning('Midtrans status sync ignored: order_id mismatch.', [
                'expected_order_code' => $order->order_code,
                'returned_order_code' => $returnedOrderId,
            ]);

            return $order;
        }

        $this->processVerifiedPayload($statusPayload, 'status_api');

        return $order->fresh(['package', 'license']) ?? $order;
    }

    /**
     * Proses payload Midtrans yang telah terverifikasi (baik dari webhook maupun Status API).
     *
     * @param  array<string, mixed>  $payload
     * @return array{status_code: int, payload: array<string, mixed>}
     */
    private function processVerifiedPayload(array $payload, string $source): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? ''));

        $fulfilledOrder = null;

        $txResult = DB::transaction(function () use (
            $orderId,
            $grossAmount,
            $transactionStatus,
            $fraudStatus,
            $payload,
            $source,
            &$fulfilledOrder,
        ): array {
            $order = Order::query()
                ->with('package')
                ->where('order_code', $orderId)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                Log::warning('Midtrans payload rejected: order not found.', [
                    'source' => $source,
                    'order_code' => $orderId,
                ]);

                return [
                    'status_code' => Response::HTTP_NOT_FOUND,
                    'payload' => [
                        'status' => 'error',
                        'code' => 'ORDER_NOT_FOUND',
                        'message' => 'Pesanan tidak ditemukan.',
                    ],
                ];
            }

            if (! $this->midtransService->amountsMatch((int) $order->amount_idr, $grossAmount)) {
                Log::warning('Midtrans payload rejected: gross_amount mismatch.', [
                    'source' => $source,
                    'order_code' => $orderId,
                    'expected_amount_idr' => (int) $order->amount_idr,
                    'gross_amount' => $grossAmount,
                ]);

                return [
                    'status_code' => Response::HTTP_UNPROCESSABLE_ENTITY,
                    'payload' => [
                        'status' => 'error',
                        'code' => 'AMOUNT_MISMATCH',
                        'message' => 'Nominal gross_amount tidak sesuai dengan pesanan.',
                    ],
                ];
            }

            $order->raw_webhook_payload = $payload;
            $order->payment_type = isset($payload['payment_type']) ? (string) $payload['payment_type'] : $order->payment_type;
            $order->midtrans_transaction_id = isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : $order->midtrans_transaction_id;

            $isSettlement = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

            if ($isSettlement) {
                if ($order->status === Order::STATUS_PAID && $order->license_id !== null) {
                    $order->save();

                    return [
                        'status_code' => Response::HTTP_OK,
                        'payload' => [
                            'status' => 'ok',
                            'message' => 'Notifikasi sudah diproses sebelumnya (idempoten).',
                        ],
                    ];
                }

                $package = $order->package;

                $license = License::query()->create([
                    'license_key' => $this->licenseKeyGenerator->generate(),
                    'status' => License::STATUS_ACTIVE,
                    'duration_days' => $package->is_lifetime ? null : $package->duration_days,
                    'is_lifetime' => (bool) $package->is_lifetime,
                    'activated_at' => null,
                    'expires_at' => null,
                    'notes' => "Order {$order->order_code} ({$order->buyer_email})",
                ]);

                $order->license_id = $license->id;
                $order->status = Order::STATUS_PAID;
                $order->paid_at = now();
                $order->save();

                $fulfilledOrder = $order->fresh(['package', 'license']);

                Log::info('Midtrans payment confirmed and license issued.', [
                    'source' => $source,
                    'order_code' => $order->order_code,
                    'payment_type' => $order->payment_type,
                    'license_id' => $license->id,
                ]);

                return [
                    'status_code' => Response::HTTP_OK,
                    'payload' => [
                        'status' => 'ok',
                        'message' => 'Pembayaran terkonfirmasi dan lisensi diterbitkan.',
                    ],
                ];
            }

            if (in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
                $order->status = Order::STATUS_REFUNDED;
                $order->save();

                if ($order->license_id !== null) {
                    License::query()
                        ->whereKey($order->license_id)
                        ->update([
                            'status' => License::STATUS_REVOKED,
                            'session_token_hash' => null,
                            'windows_session_token_hash' => null,
                        ]);
                }

                Log::info('Midtrans refund processed and linked license revoked.', [
                    'source' => $source,
                    'order_code' => $order->order_code,
                    'transaction_status' => $transactionStatus,
                ]);

                return [
                    'status_code' => Response::HTTP_OK,
                    'payload' => [
                        'status' => 'ok',
                        'message' => 'Status refund diproses dan lisensi terkait telah dicabut.',
                    ],
                ];
            }

            if ($transactionStatus === 'expire' && $order->status === Order::STATUS_PENDING) {
                $order->status = Order::STATUS_EXPIRED;
                $order->save();
            } elseif (in_array($transactionStatus, ['cancel', 'deny'], true) && $order->status === Order::STATUS_PENDING) {
                $order->status = Order::STATUS_FAILED;
                $order->save();
            } else {
                $order->save();
            }

            return [
                'status_code' => Response::HTTP_OK,
                'payload' => [
                    'status' => 'ok',
                    'message' => 'Status webhook berhasil dicatat.',
                ],
            ];
        });

        if ($fulfilledOrder !== null) {
            $this->sendFulfillmentEmailSafely($fulfilledOrder);
        }

        return $txResult;
    }

    private function sendFulfillmentEmailSafely(Order $order): void
    {
        try {
            Mail::to($order->buyer_email)->send(new OrderFulfilledMail($order));

            $order->forceFill([
                'email_sent_at' => now(),
                'email_error' => null,
            ])->save();
        } catch (Throwable $exception) {
            $order->forceFill([
                'email_error' => mb_substr($exception->getMessage(), 0, 2000),
            ])->save();
        }
    }
}
