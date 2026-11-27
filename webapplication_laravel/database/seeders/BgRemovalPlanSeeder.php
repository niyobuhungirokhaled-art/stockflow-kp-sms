<?php

namespace Database\Seeders;

use App\Models\BgRemovalPlan;
use Illuminate\Database\Seeder;

class BgRemovalPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'free-trial',
                'name' => 'Free Trial',
                'description' => 'Ofa ya kuanzia — ondoa background kwenye picha 5 za kwanza bure kabisa.',
                'price_tzs' => 0.00,
                'image_limit' => 5,
                'duration_days' => 3650,
                'is_active' => false,
                'sort_order' => 0,
            ],
            [
                'slug' => 'starter',
                'name' => 'Starter',
                'description' => 'Kifurushi cha kuanzia kwa biashara ndogo — hadi picha 50 kwa mwezi.',
                'price_tzs' => 5000.00,
                'image_limit' => 50,
                'duration_days' => 30,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'business',
                'name' => 'Business',
                'description' => 'Kifurushi bora kwa biashara zinazokua — hadi picha 250 kwa siku 30.',
                'price_tzs' => 15000.00,
                'image_limit' => 250,
                'duration_days' => 30,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'pro',
                'name' => 'Pro',
                'description' => 'Kwa maduka makubwa na katalogi kubwa — hadi picha 1,000 kwa siku 30.',
                'price_tzs' => 30000.00,
                'image_limit' => 1000,
                'duration_days' => 30,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            BgRemovalPlan::firstOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}

