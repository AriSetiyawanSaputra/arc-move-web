<?php

namespace App\Services;

use App\Models\Order;
use RuntimeException;

class OrderCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const MAX_ATTEMPTS = 50;

    /**
     * Hasilkan order_code unik berformat ARCM-YYYYMMDD-XXXXXX.
     */
    public function generate(): string
    {
        $prefix = strtoupper(trim((string) config('arcmove.license_prefix', 'ARCM'))) ?: 'ARCM';
        $dateSegment = now()->format('Ymd');
        $alphabet = self::ALPHABET;
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }

            $candidate = "{$prefix}-{$dateSegment}-{$suffix}";

            if (! Order::query()->where('order_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new RuntimeException('Gagal menghasilkan nomor pesanan unik.');
    }
}
