<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Package;
use Illuminate\Support\Facades\Http;
use RuntimeException;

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

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post($snapApiUrl, $payload);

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
