<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class FixStaffPasswords extends Command
{
    protected $signature = 'fix:staff-passwords';
    protected $description = 'Identify and hash any plain-text passwords in the users table';

    public function handle()
    {
        $users = User::all();
        $fixedCount = 0;

        foreach ($users as $user) {
            $password = $user->password;

            // Bcrypt hashes start with $2y$ or $2a$ or $2x$ and are 60 chars long
            if (!password_get_info($password)['algo']) {
                $this->info("Fixing password for: {$user->email}");
                $user->password = Hash::make($password);
                $user->save();
                $fixedCount++;
            }
        }

        $this->info("Successfully fixed {$fixedCount} passwords.");
    }
}
