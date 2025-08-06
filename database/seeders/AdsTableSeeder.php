<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\AdImages;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class AdsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $ads = [
            [
                'user_id' => 1,
                'category_id' => 1, // Items
                'subcategory_id' => 4, // Tech
                'description' => 'Ad for Tech products...',
                'location' => 'Location 1',
                'lat' => '40.7128',
                'long' => '-74.0060',
                'created_at' => Carbon::now(),
            ],
            [
                'user_id' => 2,
                'category_id' => 2, // Boats
                'subcategory_id' => 1, // Sailboat
                'description' => 'Ad for Sailboat...',
                'location' => 'Location 2',
                'lat' => '34.0522',
                'long' => '-118.2437',
                'created_at' => Carbon::now(),
            ],
            [
                'user_id' => 1,
                'category_id' => 2, // Boats
                'subcategory_id' => 2, // Motorboat
                'description' => 'Ad for Motorboat...',
                'location' => 'Location 3',
                'lat' => '51.5074',
                'long' => '-0.1278',
                'created_at' => Carbon::now(),
            ],
            [
                'user_id' => 1,
                'category_id' => 2, // Boats
                'subcategory_id' => 3, // Multihull
                'description' => 'Ad for Multihull...',
                'location' => 'Location 4',
                'lat' => '48.8566',
                'long' => '2.3522',
                'created_at' => Carbon::now(),
            ],
            [
                'user_id' => 2,
                'category_id' => 3, // Jobs
                'subcategory_id' => 4, // Assuming a valid subcategory for Jobs
                'description' => 'Ad for Job posting...',
                'location' => 'Location 5',
                'lat' => '35.6895',
                'long' => '139.6917',
                'created_at' => Carbon::now(),
            ],
            // Add more ads as necessary...
        ];

        foreach ($ads as $adData) {
            // Create the ad
            $ad = Ad::create($adData);

            // Insert images for each ad
            $images = [
                'backend/images/ads/1.jpg',
                'backend/images/ads/2.jpg',
                'backend/images/ads/3.jpg',
                'backend/images/ads/4.jpg',
            ];

            foreach ($images as $imageUrl) {
                AdImages::create([
                    'ad_id' => $ad->id,
                    'image_url' => $imageUrl,
                ]);
            }
        }
    }
}
