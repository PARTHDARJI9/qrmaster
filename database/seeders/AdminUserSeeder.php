<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds for initial production administrator.
     */
    public function run(): void
    {
        $adminEmail = env('ADMIN_EMAIL', 'admin@qrmaster.local');
        $adminPassword = env('ADMIN_PASSWORD', 'admin123456');

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'QRMASTER Administrator',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ]
        );
    }
}
