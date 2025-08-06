<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

class SubcategoryController extends Controller
{
    use ApiResponse; // Use the trait

    public function subcategoryAll() {

        $subcategory = SubCategory::query()
                    ->where('status', 'active')
                    ->latest()
                    ->get();

        if ($subcategory->isEmpty()) {
            return $this->error([], 'Sub Categorys not found', 404);
        }

        return $this->success($subcategory, 'Sub Categorys retrieved successfully');
    }

    public function subcategoryUnderCategory($id) {

        $subcategory = SubCategory::query()
                    ->where('category_id', $id)
                    ->where('status', 'active')
                    ->latest()
                    ->get();

        if ($subcategory->isEmpty()) {
            return $this->error([], 'Sub Categorys not found', 404);
        }

        return $this->success($subcategory, 'Sub Categorys retrieved successfully');
    }
}
