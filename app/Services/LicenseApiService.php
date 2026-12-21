<?php

namespace App\Services;

use App\Models\AppConfig;
use App\Models\AppRelease;
use App\Models\License;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class LicenseApiService
{
    public function __construct(
        private readonly Ed25519LicenseSigner $signer,
    ) {}

    /**
     * Aktivasi lisensi baru atau re-aktivasi pada perangkat yang sama.
     *
     * @return array{status_code: int, payload: array<string, mixed>}
     */
    public function activate(
        string $licenseKey,
        string $deviceHash,
        string $deviceModel,
        int $appVersionCode,
        string $platform = License::PLATFORM_ANDROID,
    ): array {
        $normalizedPlatform = $this->normalizePlatform($platform);
        $slot = $this->slotColumns($normalizedPlatform);
        $appConfigPayload = $this->buildAppConfigPayload($normalizedPlatform);

        if ($appConfigPayload['maintenance_mode']) {
            return [
                'status_code' => Response::HTTP_SERVICE_UNAVAILABLE,
                'payload' => [
                    'status' => 'error',
                    'code' => 'MAINTENANCE_MODE',
                    'message' => 'Server sedang dalam pemeliharaan. Silakan coba beberapa saat lagi.',
                    'app_config' => $appConfigPayload,
                ],
            ];
        }

        $normalizedHash = strtolower($deviceHash);

        return DB::transaction(function () use (
            $licenseKey,
            $normalizedHash,
            $deviceModel,
            $normalizedPlatform,
            $slot,
            $appConfigPayload,
        ): array {
            $license = License::query()
                ->where('license_key', $licenseKey)
                ->lockForUpdate()
                ->first();

            if ($license === null) {
                return $this->errorResult(
                    Response::HTTP_NOT_FOUND,
                    'LICENSE_NOT_FOUND',
                    'License Key tidak ditemukan. Periksa kembali kode lisensi Anda.',
                );
            }

            if ($license->isRevoked()) {
                return $this->errorResult(
                    Response::HTTP_FORBIDDEN,
                    'LICENSE_REVOKED',
                    'Lisensi ini telah dicabut dan tidak dapat digunakan.',
                );
            }

            if ($license->isExpired()) {
                if ($license->status !== License::STATUS_EXPIRED) {
                    $license->status = License::STATUS_EXPIRED;
                    $license->save();
                }

                return $this->errorResult(
                    Response::HTTP_FORBIDDEN,
                    'LICENSE_EXPIRED',
                    'Masa aktif lisensi Anda telah berakhir.',
                );
            }

            $existingDeviceHash = $license->{$slot['device_hash']};
            if ($existingDeviceHash !== null && ! hash_equals(strtolower((string) $existingDeviceHash), $normalizedHash)) {
                return $this->errorResult(
                    Response::HTTP_FORBIDDEN,
                    'DEVICE_MISMATCH',
                    "License Key sudah terikat pada perangkat {$slot['label']} lain. Hubungi dukungan WhatsApp untuk Reset Device.",
                );
            }

            $now = CarbonImmutable::now('UTC');

            if ($license->activated_at === null) {
                $license->activated_at = $now;

                if (! $license->is_lifetime && $license->duration_days !== null) {
                    $license->expires_at = $now->addDays((int) $license->duration_days);
                }
            }

            $sessionToken = bin2hex(random_bytes(32));

            $license->{$slot['device_hash']} = $normalizedHash;
            $license->{$slot['device_model']} = $deviceModel;
            $license->{$slot['session_token_hash']} = hash('sha256', $sessionToken);
            $license->{$slot['last_verified_at']} = $now;
            $license->save();

            $signedOfflinePayload = $this->signer->sign(
                license: $license,
                now: $now,
                deviceHash: $normalizedHash,
                platform: $normalizedPlatform,
            );

            return [
                'status_code' => Response::HTTP_OK,
                'payload' => [
                    'status' => 'ok',
                    'session_token' => $sessionToken,
                    'plan' => 'FULL',
                    'is_lifetime' => (bool) $license->is_lifetime,
                    'expires_at' => $license->is_lifetime
                        ? null
                        : $license->expires_at?->copy()->utc()->toIso8601ZuluString(),
                    'server_time_ms' => $now->getTimestampMs(),
                    'signed_offline_payload' => $signedOfflinePayload,
                    'app_config' => $appConfigPayload,
                ],
            ];
        });
    }

    /**
     * Verifikasi sesi aktif dan terbitkan signed_offline_payload baru (+48 jam).
     *
     * @return array{status_code: int, payload: array<string, mixed>}
     */
    public function verify(
        string $licenseKey,
        string $deviceHash,
        int $appVersionCode,
        ?string $bearerToken,
        string $platform = License::PLATFORM_ANDROID,
    ): array {
        $normalizedPlatform = $this->normalizePlatform($platform);
        $slot = $this->slotColumns($normalizedPlatform);
        $appConfigPayload = $this->buildAppConfigPayload($normalizedPlatform);

        if ($appConfigPayload['maintenance_mode']) {
            return [
                'status_code' => Response::HTTP_SERVICE_UNAVAILABLE,
                'payload' => [
                    'status' => 'error',
                    'code' => 'MAINTENANCE_MODE',
                    'message' => 'Server sedang dalam pemeliharaan. Silakan coba beberapa saat lagi.',
                    'app_config' => $appConfigPayload,
                ],
            ];
        }

        if ($bearerToken === null || $bearerToken === '') {
            return $this->errorResult(
                Response::HTTP_UNAUTHORIZED,
                'INVALID_SESSION',
                'Sesi tidak valid atau telah berakhir. Silakan aktivasi ulang lisensi Anda.',
            );
        }

        $normalizedHash = strtolower($deviceHash);
        $incomingTokenHash = hash('sha256', $bearerToken);

        return DB::transaction(function () use (
            $licenseKey,
            $normalizedHash,
            $incomingTokenHash,
            $normalizedPlatform,
            $slot,
            $appConfigPayload,
        ): array {
            $license = License::query()
                ->where('license_key', $licenseKey)
                ->lockForUpdate()
                ->first();

            $storedTokenHash = $license?->{$slot['session_token_hash']};
            $storedDeviceHash = $license?->{$slot['device_hash']};

            if (
                $license === null
                || $storedTokenHash === null
                || $storedDeviceHash === null
                || ! hash_equals(strtolower((string) $storedTokenHash), $incomingTokenHash)
                || ! hash_equals(strtolower((string) $storedDeviceHash), $normalizedHash)
            ) {
                return $this->errorResult(
                    Response::HTTP_UNAUTHORIZED,
                    'INVALID_SESSION',
                    'Sesi tidak valid atau perangkat telah direset. Silakan aktivasi ulang lisensi Anda.',
                );
            }

            if ($license->isRevoked()) {
                return $this->errorResult(
                    Response::HTTP_FORBIDDEN,
                    'LICENSE_REVOKED',
                    'Lisensi ini telah dicabut dan tidak dapat digunakan.',
                );
            }

            if ($license->isExpired()) {
                if ($license->status !== License::STATUS_EXPIRED) {
                    $license->status = License::STATUS_EXPIRED;
                    $license->save();
                }

                return $this->errorResult(
                    Response::HTTP_FORBIDDEN,
                    'LICENSE_EXPIRED',
                    'Masa aktif lisensi Anda telah berakhir.',
                );
            }

            $now = CarbonImmutable::now('UTC');
            $license->{$slot['last_verified_at']} = $now;
            $license->save();

            $signedOfflinePayload = $this->signer->sign(
                license: $license,
                now: $now,
                deviceHash: $normalizedHash,
                platform: $normalizedPlatform,
            );

            return [
                'status_code' => Response::HTTP_OK,
                'payload' => [
                    'status' => 'ok',
                    'plan' => 'FULL',
                    'is_lifetime' => (bool) $license->is_lifetime,
                    'expires_at' => $license->is_lifetime
                        ? null
                        : $license->expires_at?->copy()->utc()->toIso8601ZuluString(),
                    'server_time_ms' => $now->getTimestampMs(),
                    'signed_offline_payload' => $signedOfflinePayload,
                    'app_config' => $appConfigPayload,
                ],
            ];
        });
    }

    /**
     * Susun blok app_config dinamis dari tabel app_configs dan app_releases.
     *
     * @return array<string, mixed>
     */
    public function buildAppConfigPayload(string $platform = License::PLATFORM_ANDROID): array
    {
        $normalizedPlatform = $this->normalizePlatform($platform);
        $config = AppConfig::current();
        $latestRelease = AppRelease::latestRelease($normalizedPlatform);
        $fallbackDownloadUrl = rtrim((string) config('app.url'), '/').'/cek-pesanan';

        $downloadUrl = $normalizedPlatform === License::PLATFORM_WINDOWS && filled($latestRelease?->external_download_url)
            ? (string) $latestRelease->external_download_url
            : $fallbackDownloadUrl;

        return [
            'min_app_version_code' => $normalizedPlatform === License::PLATFORM_WINDOWS
                ? 1
                : (int) $config->min_app_version_code,
            'maintenance_mode' => (bool) $config->maintenance_mode,
            'announcement_text' => (string) ($config->announcement_text ?? ''),
            'support_email' => (string) $config->support_email,
            'support_whatsapp' => (string) $config->support_whatsapp,
            'latest_version_code' => $latestRelease?->version_code,
            'latest_version_name' => $latestRelease?->version_name,
            'download_url' => $downloadUrl,
        ];
    }

    private function normalizePlatform(string $platform): string
    {
        return strtolower(trim($platform)) === License::PLATFORM_WINDOWS
            ? License::PLATFORM_WINDOWS
            : License::PLATFORM_ANDROID;
    }

    /**
     * @return array{device_hash: string, device_model: string, session_token_hash: string, last_verified_at: string, label: string}
     */
    private function slotColumns(string $platform): array
    {
        if ($platform === License::PLATFORM_WINDOWS) {
            return [
                'device_hash' => 'windows_device_hash',
                'device_model' => 'windows_device_model',
                'session_token_hash' => 'windows_session_token_hash',
                'last_verified_at' => 'windows_last_verified_at',
                'label' => 'Windows',
            ];
        }

        return [
            'device_hash' => 'device_hash',
            'device_model' => 'device_model',
            'session_token_hash' => 'session_token_hash',
            'last_verified_at' => 'last_verified_at',
            'label' => 'Android',
        ];
    }

    /**
     * @return array{status_code: int, payload: array<string, mixed>}
     */
    private function errorResult(int $statusCode, string $code, string $message): array
    {
        return [
            'status_code' => $statusCode,
            'payload' => [
                'status' => 'error',
                'code' => $code,
                'message' => $message,
            ],
        ];
    }
}
