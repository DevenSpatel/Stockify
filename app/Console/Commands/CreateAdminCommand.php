<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('stockify:admin
    {--name= : Administrator display name}
    {--email= : Administrator email address}
    {--password= : Administrator password (prompted securely if omitted)}')]
#[Description('Create or update the single Stockify administrator account')]
class CreateAdminCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Administrator name', (string) config('stockify.admin.name', 'Stockify Administrator'));
        $email = $this->option('email') ?: $this->ask('Administrator email', (string) config('stockify.admin.email', ''));
        $password = $this->option('password') ?: $this->secret('Administrator password (min 8 characters)');

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:8'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = User::query()->updateOrCreate(
            ['email' => strtolower((string) $email)],
            [
                'name' => (string) $name,
                'password' => (string) $password,
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->components->info("Stockify administrator ready: {$admin->email}");

        return self::SUCCESS;
    }
}
