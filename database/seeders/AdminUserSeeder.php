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

        User::updateOrCreate(
            ['email' => 'parmarparth1718@gmail.com'],
            [
                'name' => 'Parth Parmar',
                'password' => Hash::make('admin@123'),
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'QRMASTER Administrator',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'owner@qrmaster.local'],
            [
                'name' => 'Studio Owner',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ]
        );
    }
}
