<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Provision the single Stockify administrator account from configuration.
     */
    public function run(): void
    {
        $name = (string) config('stockify.admin.name', 'Stockify Administrator');
        $email = (string) config('stockify.admin.email', '');
        $password = (string) config('stockify.admin.password', '');

        if ($email === '' || $password === '') {
            throw new RuntimeException(
                'ADMIN_EMAIL and ADMIN_PASSWORD must be configured in your .env file before running AdminSeeder.'
            );
        }

        User::query()->updateOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => $name,
                'password' => $password,
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
