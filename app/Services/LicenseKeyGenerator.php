<?php

namespace App\Services;

use App\Models\License;
use RuntimeException;

class LicenseKeyGenerator
{
    /**
     * Alfabet aman: huruf kapital & angka tanpa karakter ambigu (0, O, 1, I).
     */
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const SEGMENTS = 3;

    private const SEGMENT_LENGTH = 4;

    private const MAX_ATTEMPTS = 50;

    /**
     * Hasilkan License Key unik berformat ARCM-XXXX-XXXX-XXXX.
     */
    public function generate(): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $candidate = $this->generateCandidate();

            if (! License::query()->where('license_key', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new RuntimeException('Gagal menghasilkan License Key unik setelah beberapa percobaan.');
    }

    /**
     * Hasilkan kandidat key tanpa memeriksa database.
     */
    public function generateCandidate(): string
    {
        $prefix = strtoupper(trim((string) config('arcmove.license_prefix', 'ARCM')));
        if ($prefix === '') {
            $prefix = 'ARCM';
        }

        $alphabet = self::ALPHABET;
        $maxIndex = strlen($alphabet) - 1;
        $segments = [];

        for ($segment = 0; $segment < self::SEGMENTS; $segment++) {
            $part = '';
            for ($char = 0; $char < self::SEGMENT_LENGTH; $char++) {
                $part .= $alphabet[random_int(0, $maxIndex)];
            }
            $segments[] = $part;
        }

        return $prefix.'-'.implode('-', $segments);
    }
}
