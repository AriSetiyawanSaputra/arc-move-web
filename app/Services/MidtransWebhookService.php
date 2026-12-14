<?php

namespace App\Services;

use App\Mail\OrderFulfilledMail;
use App\Models\License;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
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
        $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? ''));

        if (! $this->midtransService->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return [
                'status_code' => Response::HTTP_FORBIDDEN,
                'payload' => [
                    'status' => 'error',
                    'code' => 'INVALID_SIGNATURE',
                    'message' => 'Signature webhook Midtrans tidak valid.',
                ],
            ];
        }

        $fulfilledOrder = null;

        $txResult = DB::transaction(function () use (
            $orderId,
            $grossAmount,
            $transactionStatus,
            $fraudStatus,
            $payload,
            &$fulfilledOrder,
        ): array {
            $order = Order::query()
                ->with('package')
                ->where('order_code', $orderId)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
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

                return [
                    'status_code' => Response::HTTP_OK,
                    'payload' => [
                        'status' => 'ok',
                        'message' => 'Pembayaran terkonfirmasi dan lisensi diterbitkan.',
                    ],
                ];
            }

            if (in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback'], true)) {
                $order->status = Order::STATUS_REFUNDED;
                $order->save();

                if ($order->license_id !== null) {
                    License::query()
                        ->whereKey($order->license_id)
                        ->update([
                            'status' => License::STATUS_REVOKED,
                            'session_token_hash' => null,
                        ]);
                }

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
