<?php

namespace App\\Console\\Commands;

use App\\Models\\User;
use Illuminate\\Console\\Command;
use Laravel\\Prompts\\password;
use Laravel\\Prompts\\text;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:create-admin-user';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the first administrator account interactively';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->components->error('A user account already exists. The initial administrator can only be created once.');

            return self::FAILURE;
        }

        $name = text(
            label: 'Full name',
            required: true,
            validate: fn (string $value): ?string => mb_strlen(trim($value)) > 255
                ? 'The name may not be greater than 255 characters.'
                : null,
        );

        $username = text(
            label: 'Username',
            required: true,
            validate: function (string $value): ?string {
                if (! preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $value)) {
                    return 'Use 3–30 characters: English letters, numbers, dots, dashes, or underscores.';
                }

                return User::query()->where('username', $value)->exists()
                    ? 'This username is already taken.'
                    : null;
            },
        );

        $email = text(
            label: 'Email address',
            required: true,
            validate: function (string $value): ?string {
                if (! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return 'Enter a valid email address.';
                }

                return User::query()->where('email', $value)->exists()
                    ? 'This email address is already registered.'
                    : null;
            },
        );

        do {
            $userPassword = password(
                label: 'Password (minimum 8 characters)',
                required: true,
                validate: fn (string $value): ?string => strlen($value) < 8
                    ? 'The password must be at least 8 characters.'
                    : null,
            );

            $passwordConfirmation = password(
                label: 'Confirm password',
                required: true,
            );

            if ($userPassword !== $passwordConfirmation) {
                $this->components->error('The passwords do not match. Please try again.');
            }
        } while ($userPassword !== $passwordConfirmation);

        $user = User::query()->create([
            'name' => trim($name),
            'username' => $username,
            'email' => $email,
            'password' => $userPassword,
        ]);

        $this->components->info('Administrator account created successfully.');
        $this->line('Username: '.$user->username);

        return self::SUCCESS;
    }
}
