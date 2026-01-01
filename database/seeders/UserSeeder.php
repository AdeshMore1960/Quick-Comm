<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Main Admin User
        User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_main_admin' => true,
            'is_banned' => false,
            'phone' => '9999999999',
            'gender' => 'male',
            'dob' => '1990-01-01',
            'country' => 'India',
            'state' => 'Maharashtra',
            'city' => 'Mumbai',
            'postal_code' => '400001',
            'address' => 'Admin Headquarters',
            'profile_image' => null,
        ]);

        // Normal Admin User
        User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_main_admin' => false,
            'is_banned' => false,
            'phone' => '8888888888',
            'gender' => 'male',
            'dob' => '1995-05-15',
            'country' => 'India',
            'state' => 'Maharashtra',
            'city' => 'Pune',
            'postal_code' => '411001',
            'address' => '123 User Street',
            'profile_image' => null,
        ]);

        // Normal User 2
        User::create([
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_main_admin' => false,
            'is_banned' => false,
            'phone' => '7777777777',
            'gender' => 'female',
            'dob' => '1998-09-10',
            'country' => 'India',
            'state' => 'Delhi',
            'city' => 'New Delhi',
            'postal_code' => '110001',
            'address' => '456 User Avenue',
            'profile_image' => null,
        ]);

        // Seller
        User::create([
            'name' => 'Seller',
            'email' => 'seller@example.com',
            'password' => Hash::make('password123'),
            'role' => 'seller',
            'is_main_admin' => false,
            'is_banned' => false,
            'phone' => '9898989898',
            'gender' => 'male',
            'dob' => '1998-09-10',
            'country' => 'India',
            'state' => 'Maharashtra',
            'city' => 'Pune',
            'postal_code' => '413102',
            'address' => '456 User Avenue',
            'profile_image' => null,
        ]);
    }
}
