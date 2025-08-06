<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class CategoriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Items', 'status' => 'active', 'created_at' => Carbon::now()],
            ['name' => 'Boats', 'status' => 'active', 'created_at' => Carbon::now()],
            ['name' => 'Jobs', 'status' => 'active', 'created_at' => Carbon::now()],
            ['name' => 'Services', 'status' => 'active', 'created_at' => Carbon::now()],
            ['name' => 'Crew', 'status' => 'active', 'created_at' => Carbon::now()],
        ];

        foreach ($categories as $category) {
            Category::create($category); // Ensure your Category model is set up for mass assignment
        }
    }
}
