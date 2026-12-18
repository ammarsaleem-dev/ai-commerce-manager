<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdminUser extends Command
{
    protected $signature = 'app:create-admin-user';

    protected $description = 'Create the first administrator account interactively';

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
                label: 'Password (minimum 12 characters, mixed case, number and symbol)',
                required: true,
                validate: fn (string $value): ?string => Validator::make(
                    ['password' => $value],
                    ['password' => ['required', Password::defaults()]],
                )->passes()
                    ? null
                    : 'The password does not meet the security policy.',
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
