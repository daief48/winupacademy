<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\AsCommand;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[AsCommand(name: 'app:make-admin', description: 'Create an admin user, or promote an existing user to admin')]
class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin
        {email : Email address of the admin}
        {--name= : Display name (when creating)}
        {--password= : Password (prompted securely if omitted; avoid passing it on the command line)}';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $name = $this->option('name') ?: $this->ask('Name', 'Administrator');
            $password = $this->option('password') ?: $this->secret('Password (min 8 characters)');

            $validator = Validator::make(
                ['email' => $email, 'name' => $name, 'password' => $password],
                ['email' => 'required|email', 'name' => 'required|string|max:255', 'password' => 'required|string|min:8'],
            );
            if ($validator->fails()) {
                $this->error(implode(' ', $validator->errors()->all()));

                return self::FAILURE;
            }

            $user = new User(['email' => $email, 'name' => $name, 'password' => $password]);
        } elseif ($this->option('password')) {
            $user->password = $this->option('password');
        }

        $user->forceFill([
            'role' => UserRole::Admin,
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->info("{$email} is now an active admin.");

        return self::SUCCESS;
    }
}
