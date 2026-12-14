<?php

namespace Database\Factories;

use App\Models\License;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<License>
 */
class LicenseFactory extends Factory
{
    private const SAFE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'license_key' => $this->generateSafeKey(),
            'status' => License::STATUS_ACTIVE,
            'duration_days' => 30,
            'is_lifetime' => false,
            'activated_at' => null,
            'expires_at' => null,
            'device_hash' => null,
            'device_model' => null,
            'session_token_hash' => null,
            'last_verified_at' => null,
            'notes' => null,
        ];
    }

    public function lifetime(): static
    {
        return $this->state(fn (array $attributes) => [
            'duration_days' => null,
            'is_lifetime' => true,
            'expires_at' => null,
        ]);
    }

    public function activated(?string $deviceHash = null, string $deviceModel = 'Samsung Galaxy A55'): static
    {
        return $this->state(function (array $attributes) use ($deviceHash, $deviceModel): array {
            $activatedAt = now();
            $isLifetime = (bool) ($attributes['is_lifetime'] ?? false);
            $durationDays = $attributes['duration_days'] ?? 30;

            return [
                'activated_at' => $activatedAt,
                'expires_at' => $isLifetime ? null : $activatedAt->copy()->addDays((int) $durationDays),
                'device_hash' => $deviceHash ?? hash('sha256', fake()->uuid()),
                'device_model' => $deviceModel,
                'session_token_hash' => hash('sha256', fake()->sha256()),
                'last_verified_at' => $activatedAt,
            ];
        });
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => License::STATUS_EXPIRED,
            'is_lifetime' => false,
            'duration_days' => 30,
            'activated_at' => now()->subDays(31),
            'expires_at' => now()->subDay(),
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => License::STATUS_REVOKED,
        ]);
    }

    private function generateSafeKey(): string
    {
        $alphabet = self::SAFE_ALPHABET;
        $max = strlen($alphabet) - 1;
        $segments = [];

        for ($segment = 0; $segment < 3; $segment++) {
            $part = '';
            for ($char = 0; $char < 4; $char++) {
                $part .= $alphabet[random_int(0, $max)];
            }
            $segments[] = $part;
        }

        return 'ARCM-'.implode('-', $segments);
    }
}
