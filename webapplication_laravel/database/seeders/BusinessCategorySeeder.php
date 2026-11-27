<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BusinessCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Hotel' => 'Hotel management, room booking, guest check-in/check-out, and housekeeping.',
            'Hotel & Guest Lounge' => 'Hotel, Guest House, and Lounge management with room reservation system.',
            'Guest House' => 'Guest House and lodging management with room booking system.',
            'Guest Lounge' => 'Lounge and Guest hospitality management.',
            'Electronics' => 'Retail of mobile phones, computers, and other electronic gadgets.',
            'Fashion'      => 'Clothing, footwear, and accessory stores.',
            'Grocery'      => 'Supermarkets, mini-marts, and food supply stores.',
            'Pharmacy'     => 'Drugstores and medical supply shops.',
            'Hardware'     => 'Construction materials, tools, and paint shops.',
            'Restaurant'   => 'Dining establishments, cafes, and fast-food outlets.',
            'Bars and Lounge'=> 'For Bars, Lounges, and Clubs.',
            'Salon'        => 'Beauty salons, barbershops, and spa centers.',
            'Stationery'   => 'Office supplies, books, and educational materials.',
            'Furniture'    => 'Home and office furniture retail.',
            'Cosmetics'    => 'Beauty products and perfume retail.',
            'Automotive'   => 'Auto parts, car sales, and repair shops.',
            'Agriculture'  => 'Farm supplies, seeds, and equipment.',
            'Service'      => 'General service providers and consultancy.',
            'Boutique'     => 'Specialized high-end clothing and accessory stores.',
            'Jewelry'      => 'Sales of precious metals and gemstones.',
            'Education'    => 'Schools, training centers, and educational services.',
            'Healthcare'   => 'Clinics and medical health services.',
            'Construction' => 'Building and civil engineering services.',
        ];

        foreach ($categories as $name => $description) {
            \App\Models\BusinessCategory::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($name)],
                [
                    'name'        => $name,
                    'description' => $description,
                    'status'      => 'active',
                ]
            );
        }
    }
}
