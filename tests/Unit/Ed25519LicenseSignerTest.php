<?php

namespace Tests\Unit;

use App\Models\License;
use App\Services\Ed25519LicenseSigner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class Ed25519LicenseSignerTest extends TestCase
{
    public function test_signed_payload_passes_verification_with_matching_public_key(): void
    {
        $keys = Ed25519LicenseSigner::generateKeyPair();
        config()->set('arcmove.ed25519_private_key', $keys['private_key']);
        config()->set('arcmove.ed25519_public_key', $keys['public_key']);
        config()->set('arcmove.offline_grace_hours', 48);

        $now = CarbonImmutable::parse('2026-12-14T10:00:00Z');
        $license = new License([
            'license_key' => 'ARCM-2345-6789-ABCD',
            'status' => License::STATUS_ACTIVE,
            'duration_days' => 30,
            'is_lifetime' => false,
            'activated_at' => $now,
            'expires_at' => $now->addDays(30),
            'device_hash' => hash('sha256', 'device-android-001'),
        ]);

        $signer = new Ed25519LicenseSigner;
        $signed = $signer->sign($license, $now);

        $this->assertSame('Ed25519', $signed['algorithm']);
        $this->assertSame('2026-12-16T10:00:00Z', $signed['valid_until']);
        $this->assertSame(SODIUM_CRYPTO_SIGN_BYTES, strlen((string) base64_decode($signed['signature'], true)));

        $decodedPayload = json_decode($signed['payload'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('FULL', $decodedPayload['plan']);
        $this->assertSame('ARCM-2345-6789-ABCD', $decodedPayload['license_key']);
        $this->assertSame('2026-12-16T10:00:00Z', $decodedPayload['valid_until']);

        $this->assertTrue($signer->verify($signed['payload'], $signed['signature']));
        $this->assertTrue(
            sodium_crypto_sign_verify_detached(
                (string) base64_decode($signed['signature'], true),
                $signed['payload'],
                (string) base64_decode($keys['public_key'], true),
            ),
        );
    }

    public function test_tampered_payload_or_forged_signature_is_rejected(): void
    {
        $keys = Ed25519LicenseSigner::generateKeyPair();
        $otherKeys = Ed25519LicenseSigner::generateKeyPair();

        $now = CarbonImmutable::parse('2026-12-14T10:00:00Z');
        $license = new License([
            'license_key' => 'ARCM-2345-6789-WXYZ',
            'status' => License::STATUS_ACTIVE,
            'duration_days' => 30,
            'is_lifetime' => false,
            'activated_at' => $now,
            'expires_at' => $now->addDays(30),
            'device_hash' => hash('sha256', 'device-android-002'),
        ]);

        $signer = new Ed25519LicenseSigner;
        $signed = $signer->sign($license, $now, $keys['private_key']);

        $tamperedPayload = substr_replace($signed['payload'], 'X', 18, 1);
        $this->assertFalse($signer->verify($tamperedPayload, $signed['signature'], $keys['public_key']));

        $forgedSignature = base64_encode(random_bytes(SODIUM_CRYPTO_SIGN_BYTES));
        $this->assertFalse($signer->verify($signed['payload'], $forgedSignature, $keys['public_key']));

        $this->assertFalse($signer->verify($signed['payload'], $signed['signature'], $otherKeys['public_key']));
        $this->assertFalse($signer->verify($signed['payload'], 'not-valid-base64!!!', $keys['public_key']));
    }

    public function test_valid_until_is_capped_at_expires_at_when_remaining_time_is_under_48_hours(): void
    {
        $keys = Ed25519LicenseSigner::generateKeyPair();
        $now = CarbonImmutable::parse('2026-12-14T10:00:00Z');
        $expiresAt = $now->addHours(12);

        $license = new License([
            'license_key' => 'ARCM-3456-789A-BCDE',
            'status' => License::STATUS_ACTIVE,
            'duration_days' => 30,
            'is_lifetime' => false,
            'activated_at' => $now->subDays(29)->subHours(12),
            'expires_at' => $expiresAt,
            'device_hash' => hash('sha256', 'device-android-003'),
        ]);

        $signer = new Ed25519LicenseSigner;
        $signed = $signer->sign($license, $now, $keys['private_key']);

        $this->assertSame($expiresAt->toIso8601ZuluString(), $signed['valid_until']);

        $decoded = json_decode($signed['payload'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($expiresAt->toIso8601ZuluString(), $decoded['valid_until']);
        $this->assertSame($expiresAt->toIso8601ZuluString(), $decoded['expires_at']);
    }

    public function test_lifetime_license_receives_full_48_hour_offline_grace_period(): void
    {
        $keys = Ed25519LicenseSigner::generateKeyPair();
        $now = CarbonImmutable::parse('2026-12-14T10:00:00Z');

        $license = new License([
            'license_key' => 'ARCM-LIFE-TIME-9999',
            'status' => License::STATUS_ACTIVE,
            'duration_days' => null,
            'is_lifetime' => true,
            'activated_at' => $now,
            'expires_at' => null,
            'device_hash' => hash('sha256', 'device-android-004'),
        ]);

        $signer = new Ed25519LicenseSigner;
        $signed = $signer->sign($license, $now, $keys['private_key']);

        $this->assertSame('2026-12-16T10:00:00Z', $signed['valid_until']);

        $decoded = json_decode($signed['payload'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($decoded['is_lifetime']);
        $this->assertNull($decoded['expires_at']);
    }

    public function test_generate_keys_artisan_command_outputs_valid_64_byte_private_and_32_byte_public_keys(): void
    {
        $exitCode = Artisan::call('arcmove:generate-keys');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertMatchesRegularExpression('/ARCMOVE_ED25519_PRIVATE_KEY=([A-Za-z0-9+\/=]+)/', $output);
        $this->assertMatchesRegularExpression('/ARCMOVE_ED25519_PUBLIC_KEY=([A-Za-z0-9+\/=]+)/', $output);

        preg_match('/ARCMOVE_ED25519_PRIVATE_KEY=([A-Za-z0-9+\/=]+)/', $output, $privateMatches);
        preg_match('/ARCMOVE_ED25519_PUBLIC_KEY=([A-Za-z0-9+\/=]+)/', $output, $publicMatches);

        $privateRaw = base64_decode($privateMatches[1], true);
        $publicRaw = base64_decode($publicMatches[1], true);

        $this->assertNotFalse($privateRaw);
        $this->assertNotFalse($publicRaw);
        $this->assertSame(64, strlen($privateRaw));
        $this->assertSame(32, strlen($publicRaw));

        $samplePayload = '{"check":"ok"}';
        $signature = sodium_crypto_sign_detached($samplePayload, $privateRaw);
        $this->assertTrue(sodium_crypto_sign_verify_detached($signature, $samplePayload, $publicRaw));
    }
}
