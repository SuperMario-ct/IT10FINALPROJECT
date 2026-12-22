<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GrantAdminAccess extends Command
{
    protected $signature = 'admin:grant {email? : The email address of the user}';

    protected $description = 'Give an existing user access to the admin panel';

    public function handle(): int
    {
        $email = $this->argument('email') ?? $this->ask('What is the email address of the user?');
        $user = User::where('email', trim((string) $email))->first();

        if (! $user) {
            $this->error('No user was found with that email address.');

            return self::FAILURE;
        }

        $user->update(['is_admin' => true]);
        $this->info("{$user->name} is now an administrator.");

        return self::SUCCESS;
    }
}
