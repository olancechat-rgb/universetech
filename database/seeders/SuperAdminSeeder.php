<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Phase 0 super admin. Roles/permissions land in Phase 1; the role
        // column is added then. Change this password before going live.
        User::query()->updateOrCreate(
            ['email' => 'admin@universetech.com'],
            [
                'name' => 'Universe Tech Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );
    }
}
