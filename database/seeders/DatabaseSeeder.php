<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@cethibrother.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);
        User::create([
            'name' => 'Accountant',
            'email' => 'accountant@cethibrother.com',
            'password' => Hash::make('accountant123'),
            'role' => 'accountant',
        ]);
        User::create([
            'name' => 'Staff User',
            'email' => 'staff@cethibrother.com',
            'password' => Hash::make('staff123'),
            'role' => 'staff',
        ]);
    }
}
