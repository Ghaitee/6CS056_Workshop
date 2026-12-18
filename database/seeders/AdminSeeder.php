<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::firstOrNew([
            'email' => 'admin@example.com',
        ]);

        $admin->forceFill([
            'name' => 'Admin',
            'password' => Hash::make('Admin@123'),
            'role' => 'admin',
        ]);

        $admin->save();
    }
}
