<?php

namespace Tests\Feature\Api;

use App\Models\AppConfig;
use App\Models\AppRelease;
use App\Models\License;
use App\Services\Ed25519LicenseSigner;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LicenseApiTest extends TestCase
{
    use RefreshDatabase;

    private string $privateKey;

    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();

        $keys = Ed25519LicenseSigner::generateKeyPair();
        $this->privateKey = $keys['private_key'];
        $this->publicKey = $keys['public_key'];

        config()->set('arcmove.ed25519_private_key', $this->privateKey);
        config()->set('arcmove.ed25519_public_key', $this->publicKey);
        config()->set('arcmove.offline_grace_hours', 48);
        config()->set('app.url', 'https://arcmove.web.id');

        AppConfig::current();
        RateLimiter::clear('license-activate');
        RateLimiter::clear('license-verify');
    }

    /**
     * @return array<string, string>
     */
    private function androidHeaders(?string $bearerToken = null): array
    {
        $headers = [
            'User-Agent' => 'ArcMoveAndroid/2.0',
            'Accept' => 'application/json',
        ];

        if ($bearerToken !== null) {
            $headers['Authorization'] = "Bearer {$bearerToken}";
        }

        return $headers;
    }

    public function test_rejects_invalid_user_agent_and_accept_headers(): void
    {
        $deviceHash = hash('sha256', 'device-header-test');

        $this->postJson('/api/v1/license/activate', [
            'license_key' => 'ARCM-2345-6789-ABCD',
            'device_hash' => $deviceHash,
            'device_model' => 'Pixel 8',
            'app_version_code' => 2,
        ], [
            'User-Agent' => 'Mozilla/5.0',
            'Accept' => 'application/json',
        ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'INVALID_USER_AGENT');

        $this->postJson('/api/v1/license/verify', [
            'license_key' => 'ARCM-2345-6789-ABCD',
            'device_hash' => $deviceHash,
            'app_version_code' => 2,
        ], [
            'User-Agent' => 'curl/8.0',
            'Accept' => 'application/json',
        ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'INVALID_USER_AGENT');

        $this->post('/api/v1/license/activate', [
            'license_key' => 'ARCM-2345-6789-ABCD',
            'device_hash' => $deviceHash,
            'device_model' => 'Pixel 8',
            'app_version_code' => 2,
        ], [
            'User-Agent' => 'ArcMoveAndroid/2.0',
            'Accept' => 'text/html',
        ])
            ->assertStatus(406)
            ->assertJsonPath('code', 'INVALID_ACCEPT_HEADER');
    }

    public function test_validates_request_payload_fields(): void
    {
        $this->postJson('/api/v1/license/activate', [
            'license_key' => '',
            'device_hash' => 'not-a-sha256-hex',
            'device_model' => '',
            'app_version_code' => 0,
        ], $this->androidHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['license_key', 'device_hash', 'device_model', 'app_version_code']);

        $this->postJson('/api/v1/license/verify', [
            'license_key' => '',
            'device_hash' => 'short',
            'app_version_code' => 'abc',
        ], $this->androidHeaders('some-token'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['license_key', 'device_hash', 'app_version_code']);
    }

    public function test_first_time_activation_binds_device_calculates_expiry_and_signs_payload(): void
    {
        $frozenNow = CarbonImmutable::parse('2026-12-14T10:00:00Z');
        $this->travelTo($frozenNow);

        AppRelease::factory()->latest()->create([
            'version_code' => 5,
            'version_name' => '2.1.0',
        ]);

        $license = License::factory()->create([
            'license_key' => 'ARCM-2345-6789-ABCD',
            'duration_days' => 30,
            'is_lifetime' => false,
            'activated_at' => null,
            'expires_at' => null,
            'device_hash' => null,
        ]);

        $deviceHash = hash('sha256', 'tecno-kl7-device-1');

        $response = $this->postJson('/api/v1/license/activate', [
            'license_key' => 'arcm-2345-6789-abcd',
            'device_hash' => strtoupper($deviceHash),
            'device_model' => 'TECNO KL7',
            'app_version_code' => 2,
        ], $this->androidHeaders());

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('plan', 'FULL')
            ->assertJsonPath('is_lifetime', false)
            ->assertJsonPath('expires_at', '2027-01-13T10:00:00Z')
            ->assertJsonPath('server_time_ms', $frozenNow->getTimestampMs())
            ->assertJsonPath('signed_offline_payload.algorithm', 'Ed25519')
            ->assertJsonPath('signed_offline_payload.valid_until', '2026-12-16T10:00:00Z')
            ->assertJsonPath('app_config.min_app_version_code', 2)
            ->assertJsonPath('app_config.maintenance_mode', false)
            ->assertJsonPath('app_config.latest_version_code', 5)
            ->assertJsonPath('app_config.latest_version_name', '2.1.0')
            ->assertJsonPath('app_config.download_url', 'https://arcmove.web.id/cek-pesanan');

        $sessionToken = (string) $response->json('session_token');
        $this->assertSame(64, strlen($sessionToken));

        $signed = $response->json('signed_offline_payload');
        $signer = new Ed25519LicenseSigner;
        $this->assertTrue($signer->verify($signed['payload'], $signed['signature'], $this->publicKey));

        $license->refresh();
        $this->assertSame($deviceHash, $license->device_hash);
        $this->assertSame('TECNO KL7', $license->device_model);
        $this->assertSame(hash('sha256', $sessionToken), $license->session_token_hash);
        $this->assertSame('2026-12-14T10:00:00Z', $license->activated_at?->utc()->toIso8601ZuluString());
        $this->assertSame('2027-01-13T10:00:00Z', $license->expires_at?->utc()->toIso8601ZuluString());
        $this->assertNotNull($license->last_verified_at);
    }

    public function test_lifetime_license_activation_keeps_expires_at_null(): void
    {
        $frozenNow = CarbonImmutable::parse('2026-12-14T10:00:00Z');
        $this->travelTo($frozenNow);

        $license = License::factory()->lifetime()->create([
            'license_key' => 'ARCM-LIFE-2345-6789',
        ]);

        $response = $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => hash('sha256', 'lifetime-device'),
            'device_model' => 'Samsung Galaxy S24',
            'app_version_code' => 2,
        ], $this->androidHeaders());

        $response->assertOk()
            ->assertJsonPath('is_lifetime', true)
            ->assertJsonPath('expires_at', null)
            ->assertJsonPath('signed_offline_payload.valid_until', '2026-12-16T10:00:00Z');

        $license->refresh();
        $this->assertNotNull($license->activated_at);
        $this->assertNull($license->expires_at);
    }

    public function test_reactivation_on_same_device_succeeds_and_rotates_session_token(): void
    {
        $activatedAt = CarbonImmutable::parse('2026-12-01T08:00:00Z');
        $expiresAt = $activatedAt->addDays(30);
        $deviceHash = hash('sha256', 'same-device-hash');
        $oldToken = bin2hex(random_bytes(32));

        $license = License::factory()->create([
            'license_key' => 'ARCM-SAME-2345-6789',
            'duration_days' => 30,
            'activated_at' => $activatedAt,
            'expires_at' => $expiresAt,
            'device_hash' => $deviceHash,
            'device_model' => 'Old Model Name',
            'session_token_hash' => hash('sha256', $oldToken),
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-12-14T10:00:00Z'));

        $response = $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceHash,
            'device_model' => 'Updated Model Name',
            'app_version_code' => 2,
        ], $this->androidHeaders());

        $response->assertOk()
            ->assertJsonPath('expires_at', $expiresAt->toIso8601ZuluString());

        $newToken = (string) $response->json('session_token');
        $this->assertNotSame($oldToken, $newToken);

        $license->refresh();
        $this->assertSame($activatedAt->toIso8601ZuluString(), $license->activated_at?->utc()->toIso8601ZuluString());
        $this->assertSame($expiresAt->toIso8601ZuluString(), $license->expires_at?->utc()->toIso8601ZuluString());
        $this->assertSame('Updated Model Name', $license->device_model);
        $this->assertSame(hash('sha256', $newToken), $license->session_token_hash);
    }

    public function test_activation_rejects_different_device_with_403_device_mismatch(): void
    {
        $originalHash = hash('sha256', 'device-a');
        $otherHash = hash('sha256', 'device-b');

        $license = License::factory()->activated($originalHash, 'Device A')->create([
            'license_key' => 'ARCM-BIND-2345-6789',
        ]);
        $originalTokenHash = $license->session_token_hash;

        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $otherHash,
            'device_model' => 'Device B',
            'app_version_code' => 2,
        ], $this->androidHeaders())
            ->assertStatus(403)
            ->assertJsonPath('code', 'DEVICE_MISMATCH');

        $license->refresh();
        $this->assertSame($originalHash, $license->device_hash);
        $this->assertSame($originalTokenHash, $license->session_token_hash);
    }

    public function test_activation_after_reset_device_allows_new_device_while_preserving_expiry(): void
    {
        $activatedAt = CarbonImmutable::parse('2026-12-01T08:00:00Z');
        $expiresAt = $activatedAt->addDays(30);

        $license = License::factory()->create([
            'license_key' => 'ARCM-RSET-2345-6789',
            'duration_days' => 30,
            'activated_at' => $activatedAt,
            'expires_at' => $expiresAt,
            'device_hash' => null,
            'device_model' => null,
            'session_token_hash' => null,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-12-14T10:00:00Z'));

        $newDeviceHash = hash('sha256', 'replacement-phone');

        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $newDeviceHash,
            'device_model' => 'Xiaomi 14',
            'app_version_code' => 2,
        ], $this->androidHeaders())
            ->assertOk()
            ->assertJsonPath('expires_at', $expiresAt->toIso8601ZuluString());

        $license->refresh();
        $this->assertSame($newDeviceHash, $license->device_hash);
        $this->assertSame($expiresAt->toIso8601ZuluString(), $license->expires_at?->utc()->toIso8601ZuluString());
    }

    public function test_activation_rejects_missing_revoked_and_expired_licenses(): void
    {
        $deviceHash = hash('sha256', 'test-device');

        $this->postJson('/api/v1/license/activate', [
            'license_key' => 'ARCM-NONE-9999-8888',
            'device_hash' => $deviceHash,
            'device_model' => 'Pixel 8',
            'app_version_code' => 2,
        ], $this->androidHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 'LICENSE_NOT_FOUND');

        $revoked = License::factory()->revoked()->create(['license_key' => 'ARCM-REVK-2345-6789']);
        $this->postJson('/api/v1/license/activate', [
            'license_key' => $revoked->license_key,
            'device_hash' => $deviceHash,
            'device_model' => 'Pixel 8',
            'app_version_code' => 2,
        ], $this->androidHeaders())
            ->assertStatus(403)
            ->assertJsonPath('code', 'LICENSE_REVOKED');

        $pastDue = License::factory()->create([
            'license_key' => 'ARCM-EXPD-2345-6789',
            'status' => License::STATUS_ACTIVE,
            'activated_at' => now()->subDays(35),
            'expires_at' => now()->subHour(),
        ]);

        $this->postJson('/api/v1/license/activate', [
            'license_key' => $pastDue->license_key,
            'device_hash' => $deviceHash,
            'device_model' => 'Pixel 8',
            'app_version_code' => 2,
        ], $this->androidHeaders())
            ->assertStatus(403)
            ->assertJsonPath('code', 'LICENSE_EXPIRED');

        $this->assertSame(License::STATUS_EXPIRED, $pastDue->fresh()->status);
    }

    public function test_verify_succeeds_with_valid_bearer_token_and_refreshes_offline_payload(): void
    {
        $t0 = CarbonImmutable::parse('2026-12-14T10:00:00Z');
        $this->travelTo($t0);

        $license = License::factory()->create([
            'license_key' => 'ARCM-VRFY-2345-6789',
            'duration_days' => 30,
        ]);

        $deviceHash = hash('sha256', 'verify-device');

        $activateResponse = $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceHash,
            'device_model' => 'OnePlus 12',
            'app_version_code' => 2,
        ], $this->androidHeaders())->assertOk();

        $sessionToken = (string) $activateResponse->json('session_token');

        $t1 = $t0->addHours(24);
        $this->travelTo($t1);

        $verifyResponse = $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceHash,
            'app_version_code' => 2,
        ], $this->androidHeaders($sessionToken));

        $verifyResponse->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('plan', 'FULL')
            ->assertJsonPath('server_time_ms', $t1->getTimestampMs())
            ->assertJsonPath('signed_offline_payload.algorithm', 'Ed25519')
            ->assertJsonPath('signed_offline_payload.valid_until', '2026-12-17T10:00:00Z');

        $signed = $verifyResponse->json('signed_offline_payload');
        $signer = new Ed25519LicenseSigner;
        $this->assertTrue($signer->verify($signed['payload'], $signed['signature'], $this->publicKey));

        $license->refresh();
        $this->assertSame($t1->toIso8601ZuluString(), $license->last_verified_at?->utc()->toIso8601ZuluString());
    }

    public function test_verify_rejects_missing_wrong_token_wrong_device_revoked_and_expired(): void
    {
        $deviceHash = hash('sha256', 'verify-secure-device');
        $rawToken = bin2hex(random_bytes(32));

        $license = License::factory()->create([
            'license_key' => 'ARCM-SESS-2345-6789',
            'activated_at' => now()->subDay(),
            'expires_at' => now()->addDays(29),
            'device_hash' => $deviceHash,
            'device_model' => 'Pixel 9',
            'session_token_hash' => hash('sha256', $rawToken),
        ]);

        // Missing Bearer token
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceHash,
            'app_version_code' => 2,
        ], $this->androidHeaders())
            ->assertStatus(401)
            ->assertJsonPath('code', 'INVALID_SESSION');

        // Wrong Bearer token
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceHash,
            'app_version_code' => 2,
        ], $this->androidHeaders('wrong-session-token'))
            ->assertStatus(401)
            ->assertJsonPath('code', 'INVALID_SESSION');

        // Wrong device_hash with valid token
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => hash('sha256', 'different-device'),
            'app_version_code' => 2,
        ], $this->androidHeaders($rawToken))
            ->assertStatus(401)
            ->assertJsonPath('code', 'INVALID_SESSION');

        // Revoked license with valid token & device
        $license->update(['status' => License::STATUS_REVOKED]);
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceHash,
            'app_version_code' => 2,
        ], $this->androidHeaders($rawToken))
            ->assertStatus(403)
            ->assertJsonPath('code', 'LICENSE_REVOKED');

        // Expired license with valid token & device
        $license->update([
            'status' => License::STATUS_ACTIVE,
            'expires_at' => now()->subMinute(),
        ]);
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $deviceHash,
            'app_version_code' => 2,
        ], $this->androidHeaders($rawToken))
            ->assertStatus(403)
            ->assertJsonPath('code', 'LICENSE_EXPIRED');

        $this->assertSame(License::STATUS_EXPIRED, $license->fresh()->status);
    }

    public function test_maintenance_mode_returns_503_on_both_endpoints(): void
    {
        AppConfig::current()->update([
            'maintenance_mode' => true,
            'announcement_text' => 'Pemeliharaan terjadwal selama 15 menit.',
        ]);

        $deviceHash = hash('sha256', 'maintenance-device');

        $this->postJson('/api/v1/license/activate', [
            'license_key' => 'ARCM-2345-6789-ABCD',
            'device_hash' => $deviceHash,
            'device_model' => 'Pixel 8',
            'app_version_code' => 2,
        ], $this->androidHeaders())
            ->assertStatus(503)
            ->assertJsonPath('code', 'MAINTENANCE_MODE')
            ->assertJsonPath('app_config.maintenance_mode', true)
            ->assertJsonPath('app_config.announcement_text', 'Pemeliharaan terjadwal selama 15 menit.');

        $this->postJson('/api/v1/license/verify', [
            'license_key' => 'ARCM-2345-6789-ABCD',
            'device_hash' => $deviceHash,
            'app_version_code' => 2,
        ], $this->androidHeaders('any-token'))
            ->assertStatus(503)
            ->assertJsonPath('code', 'MAINTENANCE_MODE')
            ->assertJsonPath('app_config.maintenance_mode', true);
    }

    public function test_rate_limiters_enforce_10_per_minute_for_activate_and_30_for_verify(): void
    {
        $deviceHash = hash('sha256', 'throttle-device');

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/license/activate', [
                'license_key' => 'ARCM-THRT-2345-6789',
                'device_hash' => $deviceHash,
                'device_model' => 'Pixel 8',
                'app_version_code' => 2,
            ], $this->androidHeaders())->assertStatus(404);
        }

        $this->postJson('/api/v1/license/activate', [
            'license_key' => 'ARCM-THRT-2345-6789',
            'device_hash' => $deviceHash,
            'device_model' => 'Pixel 8',
            'app_version_code' => 2,
        ], $this->androidHeaders())->assertStatus(429);

        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/v1/license/verify', [
                'license_key' => 'ARCM-THRT-2345-6789',
                'device_hash' => $deviceHash,
                'app_version_code' => 2,
            ], $this->androidHeaders('bad-token'))->assertStatus(401);
        }

        $this->postJson('/api/v1/license/verify', [
            'license_key' => 'ARCM-THRT-2345-6789',
            'device_hash' => $deviceHash,
            'app_version_code' => 2,
        ], $this->androidHeaders('bad-token'))->assertStatus(429);
    }
}
