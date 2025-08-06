<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\Bookmark;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Validator;

class BookmarkController extends Controller
{
    use ApiResponse; // Use the trait

    public function toggleBookmark(Request $request) {

        $user = auth()->user();

        // Check if user is authenticated
        if (!$user) {
            return $this->error([], 'User not authenticated', 401);
        }

        $validator = Validator::make($request->all(), [
            'ad_id' => 'required|integer|exists:ads,id',
            'category_id' => 'required|integer|exists:categories,id',
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 422);
        }

        $productId = $request->input('ad_id');
        $category_id = $request->input('category_id');

        // Check if the product is already in favorites
        $bookmark = Bookmark::query()
                    ->where('user_id', $user->id)
                    ->where('ad_id', $productId)
                    ->where('category_id', $category_id)
                    ->first();

        if ($bookmark) {
            // If exists, remove from favorites
            $bookmark->delete();
            return $this->success([], 'Ad removed from bookmark.');
        } else {
            // If not, add to favorites
            Bookmark::create([
                'user_id' => $user->id,
                'ad_id' => $productId,
                'category_id' => $category_id,
            ]);
            return $this->success([], 'Ad added to bookmark.');
        }
    }

    public function getBookmarks() {
        $user = auth()->user();

        if (!$user) {
            return $this->error([], 'User not authenticated', 401);
        }

        // Fetch favorite products using the relationship
        $bookmark = $user->bookmarkProducts()->with('images')->get();

        if ($bookmark->isEmpty()) {
            return $this->error([], 'No Bookmark AD found', 404);
        }

        return $this->success($bookmark, 'Bookmark AD retrieved successfully.');
    }

    public function getBookmarksUnderACategory(int $category_id) {
        $user = auth()->user();

        if (!$user) {
            return $this->error([], 'User not authenticated', 401);
        }

        // Fetch bookmarks that belong to the specified category
        $bookmarks = $user->bookmarkProducts()
            ->whereHas('bookmarkBy', function ($query) use ($category_id) {
                $query->where('category_id', $category_id);
            })
            ->with(['user:id,name,boat_name', 'images'])
            ->get();

        // Check if bookmarks are empty
        if ($bookmarks->isEmpty()) {
            return $this->error([], 'No Bookmark AD found under this category', 404);
        }

        // Return success response with bookmarks
        return $this->success($bookmarks, 'Bookmark AD retrieved successfully.');
    }
}
