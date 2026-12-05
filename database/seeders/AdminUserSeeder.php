<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();

        User::updateOrCreate(
            ['email' => 'admin@lms.local'],
            [
                'name' => 'مدير النظام',
                'role_id' => $adminRole?->id,
                'password' => 'Admin@12345',
                'is_active' => true,
            ]
        );
    }
}
