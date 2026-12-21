<?php

namespace App\Services;

use App\Models\License;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use RuntimeException;

class Ed25519LicenseSigner
{
    public const ALGORITHM = 'Ed25519';

    /**
     * Hasilkan pasangan kunci Ed25519 baru dalam format Base64 standar
     * (raw 64-byte private key & raw 32-byte public key).
     *
     * @return array{private_key: string, public_key: string}
     */
    public static function generateKeyPair(): array
    {
        self::ensureSodiumLoaded();

        $keyPair = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $publicKey = sodium_crypto_sign_publickey($keyPair);

        return [
            'private_key' => base64_encode($secretKey),
            'public_key' => base64_encode($publicKey),
        ];
    }

    /**
     * Tandatangani payload lisensi offline menggunakan Ed25519 (detached signature).
     *
     * @return array{payload: string, signature: string, algorithm: string, valid_until: string}
     */
    public function sign(
        License $license,
        ?CarbonInterface $now = null,
        ?string $privateKeyBase64 = null,
        ?string $deviceHash = null,
        string $platform = License::PLATFORM_ANDROID,
    ): array {
        self::ensureSodiumLoaded();

        $issuedAt = CarbonImmutable::instance($now ?? now())->utc();
        $graceHours = max(1, (int) config('arcmove.offline_grace_hours', 48));
        $validUntil = $issuedAt->addHours($graceHours);

        if (! $license->is_lifetime && $license->expires_at !== null) {
            $licenseExpiresAt = CarbonImmutable::instance($license->expires_at)->utc();
            if ($validUntil->greaterThan($licenseExpiresAt)) {
                $validUntil = $licenseExpiresAt;
            }
        }

        $resolvedDeviceHash = $deviceHash ?? (
            $platform === License::PLATFORM_WINDOWS
                ? $license->windows_device_hash
                : $license->device_hash
        );

        $payloadData = [
            'license_key' => $license->license_key,
            'device_hash' => $resolvedDeviceHash,
            'plan' => 'FULL',
            'is_lifetime' => (bool) $license->is_lifetime,
            'issued_at' => $issuedAt->toIso8601ZuluString(),
            'valid_until' => $validUntil->toIso8601ZuluString(),
            'expires_at' => $license->is_lifetime
                ? null
                : ($license->expires_at !== null
                    ? CarbonImmutable::instance($license->expires_at)->utc()->toIso8601ZuluString()
                    : null),
        ];

        if ($platform === License::PLATFORM_WINDOWS) {
            $payloadData['platform'] = License::PLATFORM_WINDOWS;
        }

        $payloadJson = json_encode(
            $payloadData,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );

        $secretKey = $this->decodePrivateKey($privateKeyBase64 ?? (string) config('arcmove.ed25519_private_key'));
        $signatureRaw = sodium_crypto_sign_detached($payloadJson, $secretKey);

        return [
            'payload' => $payloadJson,
            'signature' => base64_encode($signatureRaw),
            'algorithm' => self::ALGORITHM,
            'valid_until' => $validUntil->toIso8601ZuluString(),
        ];
    }

    /**
     * Verifikasi signature Ed25519 atas string JSON payload.
     */
    public function verify(
        string $payload,
        string $signatureBase64,
        ?string $publicKeyBase64 = null,
    ): bool {
        self::ensureSodiumLoaded();

        $signatureRaw = base64_decode($signatureBase64, true);
        if ($signatureRaw === false || strlen($signatureRaw) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        $publicKeyEncoded = $publicKeyBase64 ?? (string) config('arcmove.ed25519_public_key');
        if ($publicKeyEncoded === '') {
            return false;
        }

        $publicKeyRaw = base64_decode($publicKeyEncoded, true);
        if ($publicKeyRaw === false || strlen($publicKeyRaw) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return false;
        }

        return sodium_crypto_sign_verify_detached($signatureRaw, $payload, $publicKeyRaw);
    }

    private function decodePrivateKey(string $privateKeyBase64): string
    {
        if ($privateKeyBase64 === '') {
            throw new RuntimeException('ARCMOVE_ED25519_PRIVATE_KEY belum dikonfigurasi.');
        }

        $secretKey = base64_decode($privateKeyBase64, true);
        if ($secretKey === false || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new RuntimeException(
                'ARCMOVE_ED25519_PRIVATE_KEY tidak valid (harus berupa raw 64-byte Base64).',
            );
        }

        return $secretKey;
    }

    private static function ensureSodiumLoaded(): void
    {
        if (! extension_loaded('sodium')) {
            throw new RuntimeException('Ekstensi PHP ext-sodium wajib aktif untuk kriptografi Ed25519.');
        }
    }
}
