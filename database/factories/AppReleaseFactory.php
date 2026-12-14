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
            'version_code' => $versionCode,
            'version_name' => $versionName,
            'file_path' => "releases/ArcMove-v{$versionName}.apk",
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
}
