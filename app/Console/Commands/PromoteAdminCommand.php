<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteAdminCommand extends Command
{
    protected $signature = 'admin:promote {email : Email akun yang akan diberi akses admin}';

    protected $description = 'Berikan hak admin kepada akun yang sudah terdaftar.';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Akun dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true, 'is_blocked' => false, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $this->info("{$user->email} sekarang memiliki akses admin.");

        return self::SUCCESS;
    }
}
