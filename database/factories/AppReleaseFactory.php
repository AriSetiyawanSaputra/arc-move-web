<?php

namespace Database\Factories;

use App\Models\AppRelease;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppRelease>
 */
class AppReleaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $versionCode = fake()->unique()->numberBetween(2, 999);
        $versionName = "2.0.{$versionCode}";

        return [
            'platform' => AppRelease::PLATFORM_ANDROID,
            'version_code' => $versionCode,
            'version_name' => $versionName,
            'file_path' => "releases/ArcMove-v{$versionName}.apk",
            'external_download_url' => null,
            'file_size_bytes' => fake()->numberBetween(15_000_000, 45_000_000),
            'sha256_checksum' => hash('sha256', $versionName.'-'.fake()->uuid()),
            'release_notes' => 'Peningkatan performa engine Stockfish ARM64 dan stabilitas evaluasi langkah.',
            'is_latest' => false,
        ];
    }

    public function latest(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_latest' => true,
        ]);
    }

    public function windows(?string $externalUrl = null): static
    {
        return $this->state(function (array $attributes) use ($externalUrl): array {
            $versionName = '1.0.0';

            return [
                'platform' => AppRelease::PLATFORM_WINDOWS,
                'version_name' => $versionName,
                'file_path' => $externalUrl !== null ? null : "releases/ArcMove-Windows-v{$versionName}.exe",
                'external_download_url' => $externalUrl,
                'file_size_bytes' => $externalUrl !== null ? null : 28_500_000,
                'sha256_checksum' => $externalUrl !== null ? null : hash('sha256', 'windows-'.$versionName.'-'.fake()->uuid()),
                'release_notes' => 'Rilis aplikasi desktop ArcMove Windows (Tauri v2).',
            ];
        });
    }
}
