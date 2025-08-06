<?php

namespace Database\Seeders;

use App\Models\SubCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class SubCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subCategories = [
            [
                'category_id' => 5, // Assuming this ID exists in categories
                'name' => 'Crew Available',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 5, // Assuming this ID exists in categories
                'name' => 'Crewing Opportunities',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 2, // Assuming this ID exists in categories
                'name' => 'Sailboat',
                'image_url' => 'uploads/Sub Category/boat.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 2, // Assuming this ID exists in categories
                'name' => 'Motorboat',
                'image_url' => 'uploads/Sub Category/speedboat.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 2, // Assuming this ID exists in categories
                'name' => 'Multihull',
                'image_url' => 'uploads/Sub Category/boat2.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Tech',
                'image_url' => 'uploads/Sub Category/laptop.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Sails & Ropes',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Engines & Outboards',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Interior',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Exterior & Deck equipment',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Tenders and Dinghies',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Tools',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Books and Charts',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
            [
                'category_id' => 1, // Assuming this ID exists in categories
                'name' => 'Miscellaneous',
                'image_url' => 'uploads/Sub Category/cycle.png',
                'status' => 'active',
                'created_at' => Carbon::now(),
            ],
        ];

        SubCategory::insert($subCategories);
    }
}
