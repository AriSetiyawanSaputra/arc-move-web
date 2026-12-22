<?php

namespace Tests\Feature\Api;

use App\Models\AppConfig;
use App\Models\AppRelease;
use App\Models\License;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\Ed25519LicenseSigner;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WindowsDualSlotTest extends TestCase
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

        AppConfig::current()->update([
            'min_app_version_code' => 201,
        ]);

        RateLimiter::clear('license-activate');
        RateLimiter::clear('license-verify');
    }

    /**
     * @return array<string, string>
     */
    private function androidHeaders(?string $bearerToken = null): array
    {
        $headers = [
            'User-Agent' => 'ArcMoveAndroid/2.0.1',
            'Accept' => 'application/json',
        ];

        if ($bearerToken !== null) {
            $headers['Authorization'] = "Bearer {$bearerToken}";
        }

        return $headers;
    }

    /**
     * @return array<string, string>
     */
    private function windowsHeaders(?string $bearerToken = null): array
    {
        $headers = [
            'User-Agent' => 'ArcMove-Windows/1.0.0',
            'Accept' => 'application/json',
        ];

        if ($bearerToken !== null) {
            $headers['Authorization'] = "Bearer {$bearerToken}";
        }

        return $headers;
    }

    public function test_user_agent_middleware_allows_windows_and_rejects_untrusted_agents(): void
    {
        $license = License::factory()->create(['license_key' => 'ARCM-UA01-2345-6789']);
        $windowsHash = hash('sha256', 'windows-ua-machine-01');

        // Random User-Agent rejected
        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'device_model' => 'DESKTOP-RANDOM',
            'app_version_code' => 1,
            'platform' => 'windows',
        ], [
            'User-Agent' => 'RandomBot/9.9',
            'Accept' => 'application/json',
        ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'INVALID_USER_AGENT');

        // Bare prefix without version rejected
        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'device_model' => 'DESKTOP-BARE',
            'app_version_code' => 1,
            'platform' => 'windows',
        ], [
            'User-Agent' => 'ArcMove-Windows/',
            'Accept' => 'application/json',
        ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'INVALID_USER_AGENT');

        // Official ArcMove-Windows/1.0.0 accepted
        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'device_model' => 'DESKTOP-ARCWIN',
            'app_version_code' => 1,
            'platform' => 'windows',
        ], $this->windowsHeaders())
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_android_without_platform_field_remains_100_percent_backward_compatible(): void
    {
        $frozenNow = CarbonImmutable::parse('2026-12-20T08:00:00Z');
        $this->travelTo($frozenNow);

        AppRelease::factory()->latest()->create([
            'platform' => AppRelease::PLATFORM_ANDROID,
            'version_code' => 201,
            'version_name' => '2.0.1',
        ]);

        $license = License::factory()->create([
            'license_key' => 'ARCM-LEG1-2345-6789',
            'duration_days' => 30,
            'is_lifetime' => false,
        ]);

        $androidHash = hash('sha256', 'legacy-android-v201');

        // Activate WITHOUT platform field
        $activate = $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $androidHash,
            'device_model' => 'Samsung Galaxy S24',
            'app_version_code' => 201,
        ], $this->androidHeaders());

        $activate->assertOk()
            ->assertJsonStructure([
                'status',
                'session_token',
                'plan',
                'is_lifetime',
                'expires_at',
                'server_time_ms',
                'signed_offline_payload' => ['payload', 'signature', 'algorithm', 'valid_until'],
                'app_config' => [
                    'min_app_version_code',
                    'maintenance_mode',
                    'announcement_text',
                    'support_email',
                    'support_whatsapp',
                    'latest_version_code',
                    'latest_version_name',
                    'download_url',
                ],
            ])
            ->assertJsonPath('app_config.min_app_version_code', 201)
            ->assertJsonPath('app_config.latest_version_code', 201);

        $signedPayload = json_decode((string) $activate->json('signed_offline_payload.payload'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayNotHasKey('platform', $signedPayload);
        $this->assertSame($androidHash, $signedPayload['device_hash']);

        $signer = app(Ed25519LicenseSigner::class);
        $this->assertTrue($signer->verify(
            (string) $activate->json('signed_offline_payload.payload'),
            (string) $activate->json('signed_offline_payload.signature'),
            $this->publicKey,
        ));

        // Verify WITHOUT platform field
        $token = (string) $activate->json('session_token');
        $verify = $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $androidHash,
            'app_version_code' => 201,
        ], $this->androidHeaders($token));

        $verify->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('app_config.min_app_version_code', 201);

        $verifyPayload = json_decode((string) $verify->json('signed_offline_payload.payload'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayNotHasKey('platform', $verifyPayload);
    }

    public function test_single_license_supports_android_and_windows_dual_slots_simultaneously(): void
    {
        $frozenNow = CarbonImmutable::parse('2026-12-20T09:00:00Z');
        $this->travelTo($frozenNow);

        AppRelease::factory()->latest()->create([
            'platform' => AppRelease::PLATFORM_ANDROID,
            'version_code' => 201,
            'version_name' => '2.0.1',
        ]);

        AppRelease::factory()->windows('https://r2.arcmove.web.id/ArcMove-Setup-1.0.0.exe')->latest()->create([
            'version_code' => 100,
            'version_name' => '1.0.0',
        ]);

        $license = License::factory()->create([
            'license_key' => 'ARCM-DUAL-2345-6789',
            'duration_days' => 30,
            'is_lifetime' => false,
        ]);

        $androidHash = hash('sha256', 'dual-android-device');
        $windowsHash = hash('sha256', 'dual-windows-device');

        // 1. Activate Android (no platform field)
        $androidAct = $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $androidHash,
            'device_model' => 'Xiaomi 14',
            'app_version_code' => 201,
        ], $this->androidHeaders())->assertOk();

        $androidToken = (string) $androidAct->json('session_token');

        // 2. Activate Windows on the EXACT SAME license key
        $windowsAct = $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'device_model' => 'DESKTOP-GAMING-WIN11',
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders());

        $windowsAct->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('app_config.min_app_version_code', 1)
            ->assertJsonPath('app_config.latest_version_code', 100)
            ->assertJsonPath('app_config.latest_version_name', '1.0.0')
            ->assertJsonPath('app_config.download_url', 'https://r2.arcmove.web.id/ArcMove-Setup-1.0.0.exe');

        $windowsToken = (string) $windowsAct->json('session_token');
        $this->assertNotSame($androidToken, $windowsToken);

        // Verify Windows Ed25519 offline payload contains windows hash & platform=windows
        $winPayloadJson = (string) $windowsAct->json('signed_offline_payload.payload');
        $winPayload = json_decode($winPayloadJson, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($windowsHash, $winPayload['device_hash']);
        $this->assertSame('windows', $winPayload['platform']);

        $signer = app(Ed25519LicenseSigner::class);
        $this->assertTrue($signer->verify(
            $winPayloadJson,
            (string) $windowsAct->json('signed_offline_payload.signature'),
            $this->publicKey,
        ));

        // 3. Both slots verify independently with their own tokens
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $androidHash,
            'app_version_code' => 201,
        ], $this->androidHeaders($androidToken))->assertOk();

        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders($windowsToken))->assertOk();

        // Cross-slot token must NOT work on the other platform
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders($androidToken))->assertStatus(401);

        // 4. Second Windows PC with different device_hash is rejected with 403 DEVICE_MISMATCH
        //    WITHOUT disrupting Android or the first Windows PC!
        $secondWindowsHash = hash('sha256', 'dual-windows-second-pc');
        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $secondWindowsHash,
            'device_model' => 'LAPTOP-INTRUDER',
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders())
            ->assertStatus(403)
            ->assertJsonPath('code', 'DEVICE_MISMATCH');

        // Both original sessions remain 100% valid
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $androidHash,
            'app_version_code' => 201,
        ], $this->androidHeaders($androidToken))->assertOk();

        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders($windowsToken))->assertOk();
    }

    public function test_first_activation_from_windows_starts_license_expiry_countdown(): void
    {
        $frozenNow = CarbonImmutable::parse('2026-12-20T12:00:00Z');
        $this->travelTo($frozenNow);

        $license = License::factory()->create([
            'license_key' => 'ARCM-WIN1-2345-6789',
            'duration_days' => 30,
            'is_lifetime' => false,
        ]);

        $windowsHash = hash('sha256', 'windows-first-activation');

        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'device_model' => 'DESKTOP-FIRST',
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders())
            ->assertOk()
            ->assertJsonPath('expires_at', $frozenNow->addDays(30)->toIso8601ZuluString());

        $license->refresh();
        $this->assertNotNull($license->activated_at);
        $this->assertNull($license->device_hash);
        $this->assertSame($windowsHash, $license->windows_device_hash);
    }

    public function test_admin_selective_reset_device_only_clears_requested_platform_slot(): void
    {
        $admin = User::factory()->create();
        $license = License::factory()->create([
            'license_key' => 'ARCM-RST1-2345-6789',
            'duration_days' => 90,
        ]);

        $androidHash = hash('sha256', 'reset-android-slot');
        $windowsHash = hash('sha256', 'reset-windows-slot');

        $androidToken = (string) $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $androidHash,
            'device_model' => 'Pixel 9',
            'app_version_code' => 201,
        ], $this->androidHeaders())->assertOk()->json('session_token');

        $windowsToken = (string) $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'device_model' => 'DESKTOP-WIN11',
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders())->assertOk()->json('session_token');

        // Admin resets ONLY Windows slot
        $this->actingAs($admin)
            ->post(route('admin.licenses.reset-device', $license), [
                'platform' => 'windows',
            ])
            ->assertSessionHas('success');

        $license->refresh();
        $this->assertSame($androidHash, $license->device_hash);
        $this->assertNull($license->windows_device_hash);
        $this->assertNull($license->windows_session_token_hash);

        // Android verify STILL succeeds!
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $androidHash,
            'app_version_code' => 201,
        ], $this->androidHeaders($androidToken))->assertOk();

        // Windows verify is now invalidated (401)
        $this->postJson('/api/v1/license/verify', [
            'license_key' => $license->license_key,
            'device_hash' => $windowsHash,
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders($windowsToken))->assertStatus(401);

        // New Windows PC can now activate cleanly
        $newWindowsHash = hash('sha256', 'reset-windows-new-pc');
        $this->postJson('/api/v1/license/activate', [
            'license_key' => $license->license_key,
            'device_hash' => $newWindowsHash,
            'device_model' => 'DESKTOP-NEW-PC',
            'app_version_code' => 100,
            'platform' => 'windows',
        ], $this->windowsHeaders())->assertOk();
    }

    public function test_admin_windows_release_and_order_windows_download_do_not_affect_android_latest(): void
    {
        Storage::fake('releases');
        config()->set('arcmove.releases_disk', 'releases');
        config()->set('arcmove.releases_dir', 'releases');

        $admin = User::factory()->create();

        $androidRelease = AppRelease::factory()->latest()->create([
            'platform' => AppRelease::PLATFORM_ANDROID,
            'version_code' => 201,
            'version_name' => '2.0.1',
            'file_path' => 'releases/ArcMove-v2.0.1.apk',
        ]);
        Storage::disk('releases')->put('releases/ArcMove-v2.0.1.apk', 'fake-apk-content');

        // Admin creates Windows release using external R2 URL
        $r2Url = 'https://cdn.arcmove.web.id/windows/ArcMove-Setup-1.0.0.exe';
        $this->actingAs($admin)
            ->post(route('admin.releases.store'), [
                'platform' => 'windows',
                'version_code' => 100,
                'version_name' => '1.0.0',
                'external_download_url' => $r2Url,
                'release_notes' => 'Rilis perdana ArcMove Windows Tauri v2.',
                'set_as_latest' => '1',
            ])
            ->assertRedirect(route('admin.releases.index'))
            ->assertSessionHas('success');

        // Android release MUST STILL be is_latest = true!
        $this->assertTrue($androidRelease->fresh()->is_latest);

        $windowsRelease = AppRelease::latestRelease(AppRelease::PLATFORM_WINDOWS);
        $this->assertNotNull($windowsRelease);
        $this->assertSame(100, $windowsRelease->version_code);
        $this->assertSame($r2Url, $windowsRelease->external_download_url);

        // Order page shows Windows download button + SmartScreen note, and redirects safely
        $package = Package::factory()->create(['price_idr' => 49000]);
        $license = License::factory()->create();
        $paidOrder = Order::factory()->paid($license)->create(['package_id' => $package->id]);
        $pendingOrder = Order::factory()->create(['package_id' => $package->id, 'status' => Order::STATUS_PENDING]);

        $this->get('/order/'.$paidOrder->access_token)
            ->assertOk()
            ->assertSee('Download ArcMove Windows (.exe)')
            ->assertSee('Windows protected your PC')
            ->assertSee('Run anyway');

        // Pending order cannot download Windows release
        $this->get('/order/'.$pendingOrder->access_token.'/download?platform=windows')
            ->assertForbidden();

        // Paid order redirects to R2 URL for Windows, and still downloads local APK for Android
        $this->get('/order/'.$paidOrder->access_token.'/download?platform=windows')
            ->assertRedirect($r2Url);

        $this->get('/order/'.$paidOrder->access_token.'/download')
            ->assertOk()
            ->assertDownload('ArcMove-v2.0.1.apk');

        // Also test local .exe upload for Windows
        $exeFile = UploadedFile::fake()->createWithContent('ArcMove-Setup-1.0.1.exe', 'fake-windows-exe-bytes');
        $this->actingAs($admin)
            ->post(route('admin.releases.store'), [
                'platform' => 'windows',
                'version_code' => 101,
                'version_name' => '1.0.1',
                'apk_file' => $exeFile,
                'set_as_latest' => '1',
            ])
            ->assertRedirect(route('admin.releases.index'))
            ->assertSessionHas('success');

        // Android latest STILL untouched!
        $this->assertTrue($androidRelease->fresh()->is_latest);
        $this->assertFalse($windowsRelease->fresh()->is_latest);

        $this->get('/order/'.$paidOrder->access_token.'/download?platform=windows')
            ->assertOk()
            ->assertDownload('ArcMove-Windows-v1.0.1-Setup.exe');
    }
}
