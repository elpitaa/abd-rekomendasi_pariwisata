<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Admin default
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'     => 'Administrator',
                'email'    => 'admin@wisata.app',
                'username' => 'admin',
                'role'     => 'admin',
                'password' => Hash::make('admin123'),
            ]
        );

        // Akun User default
        User::updateOrCreate(
            ['username' => 'user'],
            [
                'name'     => 'Pengguna',
                'email'    => 'user@wisata.app',
                'username' => 'user',
                'role'     => 'user',
                'password' => Hash::make('user123'),
            ]
        );
    }
}
