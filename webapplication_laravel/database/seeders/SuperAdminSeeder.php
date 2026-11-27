<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Branch;
use App\Models\User;
use App\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Ensure we have an Enterprise Plan for the system business
        $plan = Plan::where('name', 'Enterprise')->first();
        if (!$plan) {
            $plan = Plan::create([
                'name' => 'Enterprise',
                'description' => 'System Plan',
                'price' => 0,
                'max_dukas' => 1000,
                'is_active' => true,
            ]);
        }

        // 2. Create the System Business (ID 1)
        $business = Business::firstOrCreate(
            ['code' => 'STK-SYS-001'],
            [
                'name' => 'StockFlow System',
                'phone' => '0000000000',
                'email' => 'system@stockflow.co.tz',
                'address' => 'Dar es Salaam, Tanzania',
                'status' => 'active',
                'plan_id' => $plan->id,
                'subscription_status' => 'active',
            ]
        );

        // 3. Create the Main Branch
        $branch = Branch::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Headquarters'],
            [
                'code' => 'HQ-001',
                'phone' => $business->phone,
                'email' => $business->email,
                'address' => $business->address,
                'status' => 'active',
            ]
        );

        // 4. Create the SuperAdmin User
        User::firstOrCreate(
            ['email' => 'info@gmail.com'],
            [
                'name' => 'System Administrator',
                'phone' => '0000000001',
                'password' => Hash::make('admin123'), // Default password
                'business_id' => $business->id,
                'branch_id' => $branch->id,
                'role' => 'super_admin',
                'status' => 'active',
            ]
        );
    }
}
