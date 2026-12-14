<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = (string) config('arcmove.admin_email', 'admin@arcmove.web.id');
        $name = (string) config('arcmove.admin_name', 'Administrator ArcMove');
        $password = (string) (config('arcmove.admin_password') ?: 'ArcMoveAdmin#2026!');

        User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );
    }
}
