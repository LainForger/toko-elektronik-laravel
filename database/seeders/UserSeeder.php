<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed akun default Admin dan Kasir Maju Jaya POS.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@majujaya.com'],
            [
                'name'     => 'Admin Maju Jaya',
                'password' => Hash::make('password'),
                'role'     => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@majujaya.com'],
            [
                'name'     => 'Kasir Maju Jaya',
                'password' => Hash::make('password'),
                'role'     => 'kasir',
            ]
        );
    }
}
