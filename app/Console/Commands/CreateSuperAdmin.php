<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-super-admin';

    protected $description = 'Create the initial super-admin account';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Super-admin name'));
        $email = strtolower(trim((string) $this->ask('Super-admin email')));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            ]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        if (User::role('super-admin')->exists()) {
            $this->error('A super-admin already exists. Creation cancelled.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Enter a strong password');
        $confirmation = (string) $this->secret('Confirm the password');

        if ($password !== $confirmation) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        try {
            Validator::make(
                ['password' => $password],
                ['password' => ['required', 'string', Password::min(12)]]
            )->validate();
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);

        $user->assignRole('super-admin');

        $this->info('Super-admin account created successfully.');
        $this->line('Email: '.$user->email);
        $this->warn('Store the credentials securely. Never share the password.');

        return self::SUCCESS;
    }
}
