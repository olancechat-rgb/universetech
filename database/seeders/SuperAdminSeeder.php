<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::query()->where('key', 'admin')->firstOrFail();

        // Change this password before going live.
        User::query()->updateOrCreate(
            ['email' => 'admin@universetech.com'],
            [
                'name' => 'Universe Tech Admin',
                'password' => Hash::make('password'),
                'role_id' => $adminRole->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
    }
}
