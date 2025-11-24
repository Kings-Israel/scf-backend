<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // IMPORTANT: Create Super Admin User and assign role
        $super_admin = [
            'name' => 'Admin',
            'email' => 'adm@amaniaccess.com',
        ];

        $admin = User::factory()->create($super_admin);

        $admin->assignRole('Admin');

        // IMPORTANT: Create Super Admin User and assign role
        $super_admin = [
            'name' => 'Admin',
            'email' => 'admin@amaniaccess.com',
        ];

        $admin = User::factory()->create($super_admin);

        $admin->assignRole('Admin');

        // // Bank Admin
        // $bank_admin = [
        //     'name' => 'Bank Admin',
        //     'email' => 'bank_admin@yofinvoice.com',
        // ];

        // $bank_admin = User::factory()->create($bank_admin);

        // $bank_admin->assignRole('Bank Admin');

        // $bank_admin2 = [
        //     'name' => 'Bank Admin',
        //     'email' => 'bank_admin2@yofinvoice.com',
        // ];

        // $bank_admin = User::factory()->create($bank_admin2);

        // $bank_admin->assignRole('Bank Admin');

        // $bank_user = [
        //     'name' => 'Bank User',
        //     'email' => 'bank_user@yofinvoice.com',
        // ];

        // $bank_user = User::factory()->create($bank_user);

        // $bank_user->assignRole('Bank User');

        // // Anchor
        // $anchor_user = [
        //     'name' => 'Anchor',
        //     'email' => 'anchor@yofinvoice.com'
        // ];

        // $anchor_user = User::factory()->create($anchor_user);

        // $anchor_user->assignRole('Company User');

        // // Vendor
        // $vendor_user = [
        //     'name' => 'Vendor',
        //     'email' => 'vendor@yofinvoice.com'
        // ];

        // $vendor_user = User::factory()->create($vendor_user);

        // $vendor_user->assignRole('Company User');

        // // Buyer
        // $buyer = [
        //     'name' => 'Buyer',
        //     'email' => 'buyer@yofinvoice.com'
        // ];

        // $buyer = User::factory()->create($buyer);

        // $buyer->assignRole('Company User');
    }
}
