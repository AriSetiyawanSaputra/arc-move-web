<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Package;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class MidtransService
{
    /**
     * Buat Snap Token baru ke Midtrans Snap API (Sandbox atau Production sesuai config).
     */
    public function createSnapToken(Order $order, Package $package): string
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $snapApiUrl = (string) config('midtrans.snap_api_url');

        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_code,
                'gross_amount' => (int) $order->amount_idr,
            ],
            'item_details' => [
                [
                    'id' => $package->slug,
                    'price' => (int) $order->amount_idr,
                    'quantity' => 1,
                    'name' => mb_substr('ArcMove - '.$package->name, 0, 50),
                ],
            ],
            'customer_details' => [
                'first_name' => $order->buyer_name ?: 'Pembeli ArcMove',
                'email' => $order->buyer_email,
                'phone' => $order->buyer_whatsapp,
            ],
            'callbacks' => [
                'finish' => route('order.show', ['accessToken' => $order->access_token]),
            ],
        ];

        $request = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);

        $notificationUrl = $this->resolvePublicWebhookUrl();
        if ($notificationUrl !== null) {
            $request = $request->withHeaders([
                'X-Append-Notification' => $notificationUrl,
            ]);
        }

        $response = $request->post($snapApiUrl, $payload);

        if ($response->failed()) {
            $errorDetail = $response->json('error_messages.0')
                ?? $response->json('status_message')
                ?? 'Gagal menghubungi gateway pembayaran Midtrans.';

            throw new RuntimeException((string) $errorDetail);
        }

        $snapToken = $response->json('token');
        if (! is_string($snapToken) || $snapToken === '') {
            throw new RuntimeException('Midtrans tidak mengembalikan Snap Token yang valid.');
        }

        return $snapToken;
    }

    /**
     * Ambil status transaksi terbaru langsung dari Midtrans Core Status API (server-to-server).
     *
     * @return array<string, mixed>|null
     */
    public function getTransactionStatus(string $orderCode): ?array
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '' || $orderCode === '') {
            return null;
        }

        $baseUrl = rtrim((string) config('midtrans.core_api_url'), '/');
        if ($baseUrl === '') {
            return null;
        }

        $url = $baseUrl.'/'.rawurlencode($orderCode).'/status';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(8)
                ->get($url);
        } catch (Throwable $exception) {
            Log::warning('Midtrans status API request failed.', [
                'order_code' => $orderCode,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        $data = $response->json();
        if (! is_array($data)) {
            Log::warning('Midtrans status API returned non-JSON response.', [
                'order_code' => $orderCode,
                'http_status' => $response->status(),
            ]);

            return null;
        }

        $statusCode = (string) ($data['status_code'] ?? $response->status());

        // 404 dari Midtrans berarti pembeli belum memilih metode bayar di popup Snap.
        if ($statusCode === '404' || $response->status() === 404) {
            return null;
        }

        if ($response->failed() || empty($data['transaction_status'])) {
            Log::warning('Midtrans status API returned unsuccessful payload.', [
                'order_code' => $orderCode,
                'http_status' => $response->status(),
                'status_code' => $statusCode,
                'status_message' => $data['status_message'] ?? null,
            ]);

            return null;
        }

        return $data;
    }

    /**
     * Pastikan URL webhook yang dikirim via X-Append-Notification adalah URL HTTPS publik.
     */
    private function resolvePublicWebhookUrl(): ?string
    {
        $url = route('api.webhooks.midtrans');
        $parsed = parse_url($url);

        if (! is_array($parsed)) {
            return null;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            return null;
        }

        if (
            in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.localhost')
        ) {
            return null;
        }

        return $url;
    }

    /**
     * Verifikasi SHA-512 signature_key dari webhook Midtrans menggunakan hash_equals().
     */
    public function verifySignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $signatureKey,
    ): bool {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, strtolower($signatureKey));
    }

    /**
     * Cocokkan nominal gross_amount dari webhook (mis. "49000.00") dengan amount_idr di DB.
     */
    public function amountsMatch(int $expectedAmountIdr, string|int|float $grossAmount): bool
    {
        if (! is_numeric($grossAmount)) {
            return false;
        }

        $numericAmount = (float) $grossAmount;

        return abs($numericAmount - $expectedAmountIdr) < 0.01;
    }
}
