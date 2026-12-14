<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $days = fake()->randomElement([30, 60, 90, 180]);
        $name = "Akses {$days} Hari ".Str::upper(Str::random(3));

        return [
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'name' => $name,
            'duration_days' => $days,
            'is_lifetime' => false,
            'price_idr' => fake()->randomElement([49000, 89000, 119000, 199000]),
            'badge_text' => null,
            'features_json' => [
                'Akses penuh engine analisis papan catur Stockfish lokal ARM64',
                'Pelatih evaluasi langkah real-time tanpa root',
                'Dukungan mode offline hingga 48 jam',
                'Aktivasi instan untuk 1 perangkat Android',
            ],
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }

    public function lifetime(): static
    {
        return $this->state(fn (array $attributes) => [
            'duration_days' => null,
            'is_lifetime' => true,
            'badge_text' => 'Sekali Bayar',
            'price_idr' => 249000,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
