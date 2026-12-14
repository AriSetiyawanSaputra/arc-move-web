<?php

namespace Database\Factories;

use App\Models\License;
use App\Models\Order;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_code' => 'ARCM-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'access_token' => (string) Str::uuid(),
            'package_id' => Package::factory(),
            'license_id' => null,
            'buyer_name' => fake()->name(),
            'buyer_email' => fake()->safeEmail(),
            'buyer_whatsapp' => '628'.fake()->numerify('##########'),
            'amount_idr' => 49000,
            'status' => Order::STATUS_PENDING,
            'payment_type' => null,
            'midtrans_transaction_id' => null,
            'midtrans_snap_token' => null,
            'raw_webhook_payload' => null,
            'paid_at' => null,
            'email_sent_at' => null,
            'email_error' => null,
        ];
    }

    public function paid(?License $license = null): static
    {
        return $this->state(fn (array $attributes) => [
            'license_id' => $license?->id ?? License::factory(),
            'status' => Order::STATUS_PAID,
            'payment_type' => 'qris',
            'midtrans_transaction_id' => (string) Str::uuid(),
            'paid_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Order::STATUS_EXPIRED,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Order::STATUS_FAILED,
        ]);
    }

    public function refunded(?License $license = null): static
    {
        return $this->state(fn (array $attributes) => [
            'license_id' => $license?->id ?? License::factory()->revoked(),
            'status' => Order::STATUS_REFUNDED,
        ]);
    }
}
