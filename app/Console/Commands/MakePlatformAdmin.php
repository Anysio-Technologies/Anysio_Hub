<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakePlatformAdmin extends Command
{
    protected $signature = 'hub:make-admin {email}';

    protected $description = 'Give an existing Anysio account platform admin access';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower($this->argument('email')))->first();
        if (! $user) {
            $this->error('No account with that email. Register it first.');

            return self::FAILURE;
        }

        $user->forceFill(['is_platform_admin' => true])->save();
        $this->info($user->email.' is now a platform admin.');

        return self::SUCCESS;
    }
}
