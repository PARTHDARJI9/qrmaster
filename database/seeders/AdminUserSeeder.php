<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds for initial production administrator without overwriting existing passwords.
     */
    public function run(): void
    {
        $adminEmail = env('ADMIN_EMAIL', 'admin@qrmaster.local');
        $adminPassword = env('ADMIN_PASSWORD', 'admin123456');

        $accounts = [
            ['email' => 'parmarparth1718@gmail.com', 'name' => 'Parth Parmar', 'password' => 'admin@123'],
            ['email' => $adminEmail, 'name' => 'QRMASTER Administrator', 'password' => $adminPassword],
            ['email' => 'owner@qrmaster.local', 'name' => 'Studio Owner', 'password' => $adminPassword],
        ];

        foreach ($accounts as $acc) {
            $existing = User::where('email', $acc['email'])->first();
            if (! $existing) {
                User::create([
                    'name' => $acc['name'],
                    'email' => $acc['email'],
                    'password' => Hash::make($acc['password']),
                    'is_active' => true,
                ]);
            } elseif (! $existing->is_active) {
                $existing->update(['is_active' => true]);
            }
        }
    }
}
