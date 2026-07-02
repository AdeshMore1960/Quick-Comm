<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $commonPassword = Hash::make('Adesh@1234');
        $verifiedAt = now();

        $fixedAccounts = [
            [
                'name' => 'Admin',
                'email' => 'admin@example.com',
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
                'is_seller_approved' => false,
                'seller_applied_at' => null,
                'seller_rejected_at' => null,
                'seller_rejection_reason' => null,
            ],
            [
                'name' => 'User',
                'email' => 'user@example.com',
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
                'is_seller_approved' => false,
                'seller_applied_at' => null,
                'seller_rejected_at' => null,
                'seller_rejection_reason' => null,
            ],
            [
                'name' => 'Seller',
                'email' => 'seller@example.com',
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
                'is_seller_approved' => true,
                'seller_applied_at' => now()->subDays(15),
                'seller_rejected_at' => null,
                'seller_rejection_reason' => null,
            ],
            [
                'name' => 'Pending Seller Applicant',
                'email' => 'pending-seller@example.com',
                'role' => 'user',
                'is_main_admin' => false,
                'is_banned' => false,
                'phone' => '9012345678',
                'gender' => 'female',
                'dob' => '1996-02-20',
                'country' => 'India',
                'state' => 'Karnataka',
                'city' => 'Bengaluru',
                'postal_code' => '560001',
                'address' => '789 Market Lane',
                'is_seller_approved' => false,
                'seller_applied_at' => now()->subDays(3),
                'seller_rejected_at' => null,
                'seller_rejection_reason' => null,
            ],
            [
                'name' => 'Rejected Seller Applicant',
                'email' => 'rejected-seller@example.com',
                'role' => 'user',
                'is_main_admin' => false,
                'is_banned' => false,
                'phone' => '9098765432',
                'gender' => 'male',
                'dob' => '1994-11-05',
                'country' => 'India',
                'state' => 'Tamil Nadu',
                'city' => 'Chennai',
                'postal_code' => '600001',
                'address' => '22 Commerce Street',
                'is_seller_approved' => false,
                'seller_applied_at' => now()->subDays(12),
                'seller_rejected_at' => now()->subDays(9),
                'seller_rejection_reason' => 'Please provide complete store and GST details.',
            ],
        ];

        foreach ($fixedAccounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                array_merge($account, [
                    'password' => $commonPassword,
                    'email_verified_at' => $verifiedAt,
                    'profile_image' => null,
                    'banned_at' => null,
                ])
            );
        }

        // Keep seed runs repeatable by topping up to target counts per role.
        $targetUsers = 24;
        $targetApprovedSellers = 8;

        $existingUserCount = User::where('role', 'user')->count();
        $existingSellerCount = User::where('role', 'seller')->where('is_seller_approved', true)->count();

        $missingUsers = max(0, $targetUsers - $existingUserCount);
        $missingSellers = max(0, $targetApprovedSellers - $existingSellerCount);

        if ($missingUsers > 0) {
            User::factory()
                ->count($missingUsers)
                ->state(fn () => [
                    'password' => $commonPassword,
                    'role' => 'user',
                    'is_main_admin' => false,
                    'is_banned' => false,
                    'banned_at' => null,
                    'is_seller_approved' => false,
                    'seller_applied_at' => null,
                    'seller_rejected_at' => null,
                    'seller_rejection_reason' => null,
                    'phone' => fake()->numerify('9#########'),
                    'gender' => fake()->randomElement(['male', 'female', 'other']),
                    'dob' => fake()->dateTimeBetween('-45 years', '-18 years')->format('Y-m-d'),
                    'country' => 'India',
                    'state' => fake()->state(),
                    'city' => fake()->city(),
                    'postal_code' => fake()->postcode(),
                    'address' => fake()->streetAddress(),
                    'profile_image' => null,
                ])
                ->create();
        }

        if ($missingSellers > 0) {
            User::factory()
                ->count($missingSellers)
                ->state(fn () => [
                    'password' => $commonPassword,
                    'role' => 'seller',
                    'is_main_admin' => false,
                    'is_banned' => false,
                    'banned_at' => null,
                    'is_seller_approved' => true,
                    'seller_applied_at' => fake()->dateTimeBetween('-90 days', '-10 days'),
                    'seller_rejected_at' => null,
                    'seller_rejection_reason' => null,
                    'phone' => fake()->numerify('9#########'),
                    'gender' => fake()->randomElement(['male', 'female', 'other']),
                    'dob' => fake()->dateTimeBetween('-50 years', '-20 years')->format('Y-m-d'),
                    'country' => 'India',
                    'state' => fake()->state(),
                    'city' => fake()->city(),
                    'postal_code' => fake()->postcode(),
                    'address' => fake()->streetAddress(),
                    'profile_image' => null,
                ])
                ->create();
        }
    }
}
