<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\AdImages;
use App\Models\FirebaseTokens;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;

class AdController extends Controller
{
    use ApiResponse;

    /**
     * Created A Ad
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the ad Create query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function store(Request $request) {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|integer|exists:categories,id',
            'subcategory_id' => 'nullable|integer|exists:sub_categories,id',
            'image' => 'required|array|max:4',
            'image.*' => 'image|mimes:png,jpg,jpeg|max:10240', // Adjusting to handle multiple images
            'description' => 'required|string',
            'location' => 'required|string|max:255',
            'lat' => 'required|numeric',
            'long' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors(), 422);
        }

        $user = auth()->user();

        // Check if user is authenticated
        if (!$user) {
            return $this->error([], 'User not authenticated', 401);
        }

        try {
            DB::beginTransaction();

            $ad = Ad::create([
                'user_id' => $user->id,
                'category_id' => $request->category_id,
                'subcategory_id' => $request->subcategory_id,
                'description' => $request->description,
                'location' => $request->location,
                'lat' => $request->lat,
                'long' => $request->long,
            ]);


            $imageUrls = [];


            if ($request->hasFile('image')) {
                foreach ($request->file('image') as $key => $image) {
                    $imageName = uploadImage($image, 'Ad');

                     // Save the image URL to the ad_images table
                    $images = AdImages::create([
                        'ad_id' => $ad->id,
                        'image_url' => $imageName,
                    ]);

                    $imageUrls[] = $images;
                }
            }

            $notification = Notification::create([
                'user_id' => $user->id,
                'ad_id' => $ad->id,
                'notifiable_id' => $user->id,
                'title' => 'Your Ad Has Been Successfully Created',
            ]);


            //Send fire base notification
            $device_tokens = FirebaseTokens::where(function ($query) {
                    $query->where('user_id', '!=', auth()->id())
                        ->orWhereNull('user_id');
                })
                ->where('is_active', '1')
                ->get();
            $data = [
                'id' => $ad->id,
                'message' =>  $user->name . ' has created a new advertisement.',
                'description' => $ad->description,
            ];
            foreach ($device_tokens as $device_token) {
                $this->sendNotifyMobile($device_token->token,$data);
            }

            $response = [
                'ad' => $ad,
                'images' => $imageUrls,
            ];

            DB::commit();

            return $this->success($response, 'Your Ad Has Been Successfully Created', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * All Items(category) Ads
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the all ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function itemAds(float $latitude, float $longitude, int $radius = 10) {
        try {
            $currentUserId = auth()->id(); // Get the current user's ID

            // Query ads with calculated distance using the Haversine formula
            $data = Ad::query()
                ->select('*', DB::raw("(
                    6371 * acos(
                        cos(radians($latitude)) * cos(radians(lat)) *
                        cos(radians(`long`) - radians($longitude)) +
                        sin(radians($latitude)) * sin(radians(lat))
                    )
                ) AS distance")) // Earth radius in kilometers, replace 6371 with 3959 for miles
                ->having('distance', '<', $radius) // Filter ads within the given radius
                ->with(['category', 'subCategory', 'user', 'images'])
                ->withCount(['bookmarkBy as is_bookmarked' => function ($query) use ($currentUserId) {
                    $query->where('user_id', $currentUserId); // Check if the current user has bookmarked the ad
                }])
                ->where('category_id', 1)
                ->orderBy('distance', 'asc') // Order by nearest distance
                ->paginate(10);

            // Check if data is empty
            if ($data->isEmpty()) {
                return $this->error([], 'Ads not found', 404);
            }

            // Prepare the response
            $response = [
                'ads' => $data->items(),
                'pagination' => [
                    'current_page' => $data->currentPage(),
                    'last_page' => $data->lastPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                    'next_page' => $data->nextPageUrl(),
                    'prev_page' => $data->previousPageUrl(),
                ],
            ];

            return $this->success($response, 'Ads retrieved successfully');

        } catch (\Exception $e) {
            // Return a generic error response
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * All BoatsAds(category) Ads
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the all ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function boatsAds(float $latitude, float $longitude, int $radius = 10) {
        try {
            $currentUserId = auth()->id(); // Get the current user's ID

            // Query ads with calculated distance using the Haversine formula
            $data = Ad::query()
                ->select('*', DB::raw("(
                    6371 * acos(
                        cos(radians($latitude)) * cos(radians(lat)) *
                        cos(radians(`long`) - radians($longitude)) +
                        sin(radians($latitude)) * sin(radians(lat))
                    )
                ) AS distance")) // Earth radius in kilometers, replace 6371 with 3959 for miles
                ->having('distance', '<', $radius) // Filter ads within the given radius
                ->with(['category', 'subCategory', 'user', 'images'])
                ->withCount(['bookmarkBy as is_bookmarked' => function ($query) use ($currentUserId) {
                    $query->where('user_id', $currentUserId); // Check if the current user has bookmarked the ad
                }])
                ->where('category_id', 2)
                ->orderBy('distance', 'asc') // Order by nearest distance
                ->paginate(10);

            // Check if data is empty
            if ($data->isEmpty()) {
                return $this->error([], 'Ads not found', 404);
            }

            // Prepare the response
            $response = [
                'ads' => $data->items(),
                'pagination' => [
                    'current_page' => $data->currentPage(),
                    'last_page' => $data->lastPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                    'next_page' => $data->nextPageUrl(),
                    'prev_page' => $data->previousPageUrl(),
                ],
            ];

            return $this->success($response, 'Ads retrieved successfully');

        } catch (\Exception $e) {
            // Return a generic error response
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * All Jobs(category) Ads
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the all ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function jobsAds(float $latitude, float $longitude, int $radius = 10) {
        try {
            $currentUserId = auth()->id(); // Get the current user's ID

            // Query ads with calculated distance using the Haversine formula
            $data = Ad::query()
                ->select('*', DB::raw("(
                    6371 * acos(
                        cos(radians($latitude)) * cos(radians(lat)) *
                        cos(radians(`long`) - radians($longitude)) +
                        sin(radians($latitude)) * sin(radians(lat))
                    )
                ) AS distance")) // Earth radius in kilometers, replace 6371 with 3959 for miles
                ->having('distance', '<', $radius) // Filter ads within the given radius
                ->with(['category', 'subCategory', 'user', 'images'])
                ->withCount(['bookmarkBy as is_bookmarked' => function ($query) use ($currentUserId) {
                    $query->where('user_id', $currentUserId); // Check if the current user has bookmarked the ad
                }])
                ->where('category_id', 3)
                ->orderBy('distance', 'asc') // Order by nearest distance
                ->paginate(10);

            // Check if data is empty
            if ($data->isEmpty()) {
                return $this->error([], 'Ads not found', 404);
            }

            // Prepare the response
            $response = [
                'ads' => $data->items(),
                'pagination' => [
                    'current_page' => $data->currentPage(),
                    'last_page' => $data->lastPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                    'next_page' => $data->nextPageUrl(),
                    'prev_page' => $data->previousPageUrl(),
                ],
            ];

            return $this->success($response, 'Ads retrieved successfully');

        } catch (\Exception $e) {
            // Return a generic error response
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * All Services(category) Ads
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the all ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function servicesAds(float $latitude, float $longitude, int $radius = 10) {
        try {
            $currentUserId = auth()->id(); // Get the current user's ID

            // Query ads with calculated distance using the Haversine formula
            $data = Ad::query()
                ->select('*', DB::raw("(
                    6371 * acos(
                        cos(radians($latitude)) * cos(radians(lat)) *
                        cos(radians(`long`) - radians($longitude)) +
                        sin(radians($latitude)) * sin(radians(lat))
                    )
                ) AS distance")) // Earth radius in kilometers, replace 6371 with 3959 for miles
                ->having('distance', '<', $radius) // Filter ads within the given radius
                ->with(['category', 'subCategory', 'user', 'images'])
                ->withCount(['bookmarkBy as is_bookmarked' => function ($query) use ($currentUserId) {
                    $query->where('user_id', $currentUserId); // Check if the current user has bookmarked the ad
                }])
                ->where('category_id', 4)
                ->orderBy('distance', 'asc') // Order by nearest distance
                ->paginate(10);

            // Check if data is empty
            if ($data->isEmpty()) {
                return $this->error([], 'Ads not found', 404);
            }

            // Prepare the response
            $response = [
                'ads' => $data->items(),
                'pagination' => [
                    'current_page' => $data->currentPage(),
                    'last_page' => $data->lastPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                    'next_page' => $data->nextPageUrl(),
                    'prev_page' => $data->previousPageUrl(),
                ],
            ];

            return $this->success($response, 'Ads retrieved successfully');

        } catch (\Exception $e) {
            // Return a generic error response
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * All Crew(category) Ads
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the all ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function crewAds(float $latitude, float $longitude, int $radius = 10) {
        try {
            $currentUserId = auth()->id(); // Get the current user's ID

            // Query ads with calculated distance using the Haversine formula
            $data = Ad::query()
                ->select('*', DB::raw("(
                    6371 * acos(
                        cos(radians($latitude)) * cos(radians(lat)) *
                        cos(radians(`long`) - radians($longitude)) +
                        sin(radians($latitude)) * sin(radians(lat))
                    )
                ) AS distance")) // Earth radius in kilometers, replace 6371 with 3959 for miles
                ->having('distance', '<', $radius) // Filter ads within the given radius
                ->with(['category', 'subCategory', 'user', 'images'])
                ->withCount(['bookmarkBy as is_bookmarked' => function ($query) use ($currentUserId) {
                    $query->where('user_id', $currentUserId); // Check if the current user has bookmarked the ad
                }])
                ->where('category_id', 5)
                ->orderBy('distance', 'asc') // Order by nearest distance
                ->paginate(10);

            // Check if data is empty
            if ($data->isEmpty()) {
                return $this->error([], 'Ads not found', 404);
            }

            // Prepare the response
            $response = [
                'ads' => $data->items(),
                'pagination' => [
                    'current_page' => $data->currentPage(),
                    'last_page' => $data->lastPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                    'next_page' => $data->nextPageUrl(),
                    'prev_page' => $data->previousPageUrl(),
                ],
            ];

            return $this->success($response, 'Ads retrieved successfully');

        } catch (\Exception $e) {
            // Return a generic error response
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * Edit Ad
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request edit ad.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

     public function edit(Request $request, $id) {
        $validator = Validator::make($request->all(), [
            'category_id' => 'nullable|integer|exists:categories,id',
            'subcategory_id' => 'nullable|integer|exists:sub_categories,id',
            'image' => 'nullable|array|max:4', // Allow the array to be nullable and limit to 4 items
            'image.*' => 'nullable|image|mimes:png,jpg,jpeg|max:10240', // Allow multiple images
            'description' => 'required|string',
            'location' => 'required|string|max:255',
            'lat' => 'required|numeric',
            'long' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors(), 422);
        }

        $user = auth()->user();

        // Check if user is authenticated
        if (!$user) {
            return $this->error([], 'User not authenticated', 401);
        }

        $ad = Ad::with('images')->find($id);

        // Check if the ad was found
        if ($ad === null) {
            return $this->error([], 'Ad not found', 404);
        }

        try {

            // Update the ad's core details
            $updateData = [
                'description' => $request->description,
                'location' => $request->location,
                'lat' => $request->lat,
                'long' => $request->long,
            ];

            // Conditionally add category_id if it's not null
            if ($request->filled('category_id')) {
                $updateData['category_id'] = $request->category_id;
            }

            // Conditionally add subcategory_id if it's not null
            if ($request->filled('subcategory_id')) {
                $updateData['subcategory_id'] = $request->subcategory_id;
            }

            $ad->update($updateData);

            // Handle images
            if ($request->hasFile('image')) {
                // Delete existing images
                foreach ($ad->images as $image) {
                    $previousImagePath = public_path($image->image_url);
                    if (file_exists($previousImagePath)) {
                        unlink($previousImagePath);
                    }
                    $image->delete(); // Remove the image record from the database
                }

                // Upload new images
                $imageUrls = [];
                foreach ($request->file('image') as $image) {
                    $imageName = uploadImage($image, 'Ad');

                    // Save the new image URL to the ad_images table
                    $adImage = AdImages::create([
                        'ad_id' => $ad->id,
                        'image_url' => $imageName,
                    ]);

                    $imageUrls[] = $adImage;
                }
            }

            // $response = [
            //     'ad' => $ad,
            //     'images' => $imageUrls,
            // ];

            return $this->success($ad, 'Ad Updated Successfully', 200);
        } catch (\Exception $e) {
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * Delete Ad
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the Delete Ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function deleteAd(int $id) {

        try{

            $ad = Ad::with('images')->where('id', $id)->first();

            // Check if user is authenticated
            if (!$ad) {
                return $this->error([], 'Ad Not Found', 401);
            }


            foreach ($ad->images as $image) {
                $previousImagePath = public_path($image->image_url);
                if (file_exists($previousImagePath)) {
                    unlink($previousImagePath);
                }
                $image->delete(); // Delete the image record from the database
            }

            $ad->delete();

            return $this->success([], 'Ad Deleted Successful', 200);
        } catch (\Exception $e) {
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * All Ads Under A Categorys
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the all ad Under A Categorys query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function adsUnderCategoryAndSubCategory($category_id, $subcategory_id = null) {
        $currentUserId = auth()->id(); // Get the current user's ID

        $data = Ad::query()
            ->with(['category', 'subCategory', 'user', 'images'])
            ->where('category_id', $category_id) // Filter by category
            ->when($subcategory_id, function ($query) use ($subcategory_id) {
                $query->where('subcategory_id', $subcategory_id); // Filter by subcategory if not null
            })
            ->latest()
            ->get()
            ->map(function ($ad) use ($currentUserId) {
                // Check if the ad is bookmarked by the current user
                $ad->is_bookmarked = $ad->bookmarkBy->contains($currentUserId);
                unset($ad->bookmarkBy);
                return $ad;
            });


        if ($data->isEmpty()) {
            return $this->error([], 'Ads not found', 404);
        }

        return $this->success($data, 'Ad retrieved successfully');
    }


    /**
     * Single Ad
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the single ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function singleAd($id) {

        // Retrieve the ad with related user and category
        $currentUserId = auth()->id(); // Get the current user's ID

        $data = Ad::query()
            ->with(['category', 'subCategory', 'user', 'images'])
            ->where('id', $id)
            ->first();

        if ($data) {
        // Check if the ad is bookmarked by the current user
            $data->is_bookmarked = $data->bookmarkBy->contains($currentUserId);
            unset($data->bookmarkBy);
        }

        // Check if the ad was found
        if ($data === null) {
            return $this->error([], 'Ad not found', 404);
        }

        // Return the ad data with a success message
        return $this->success($data, 'Ad retrieved successfully');
    }

    /**
     * My Item Ads
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the my ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function myAdItems(Request $request) {
        $user = auth()->user();

        if (!$user) {
            return $this->error([], 'User not authenticated', 401);
        }

        // Get the authenticated user's ID
        $userId = $user->id;

        // Retrieve the ads with related category and paginate results
        $data = Ad::query()
            ->with(['category', 'subCategory', 'user', 'images'])
            ->where('user_id', $userId)
            ->where('category_id', 1)
            ->latest() // Optional: Order by latest ads
            ->paginate(10); // Paginate results

        // Check if the data is empty
        if ($data->isEmpty()) {
            return $this->error([], 'No ads found for this user', 404);
        }

        // Map the data to include bookmark flag
        $ads = $data->map(function ($ad) use ($userId) {
            $ad->is_bookmarked = $ad->bookmarkBy->contains($userId);
            unset($ad->bookmarkBy); // Remove unnecessary relationship data
            return $ad;
        });

        // Prepare the response with pagination details
        $response = [
            'ads' => $ads,
            'pagination' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'next_page' => $data->nextPageUrl(),
                'prev_page' => $data->previousPageUrl(),
            ],
        ];

        return $this->success($response, 'Ads retrieved successfully');
    }

    /**
     * My Service Ads
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the my ad query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function myAdService(Request $request) {
        $user = auth()->user();

        if (!$user) {
            return $this->error([], 'User not authenticated', 401);
        }

        // Get the authenticated user's ID
        $userId = $user->id;

        // Retrieve the ads with related category and paginate results
        $data = Ad::query()
            ->with(['category', 'subCategory', 'user', 'images'])
            ->where('user_id', $userId)
            ->where('category_id', 4)
            ->latest() // Optional: Order by latest ads
            ->paginate(10); // Paginate results

        // Check if the data is empty
        if ($data->isEmpty()) {
            return $this->error([], 'No ads found for this user', 404);
        }

        // Map the data to include bookmark flag
        $ads = $data->map(function ($ad) use ($userId) {
            $ad->is_bookmarked = $ad->bookmarkBy->contains($userId);
            unset($ad->bookmarkBy); // Remove unnecessary relationship data
            return $ad;
        });

        // Prepare the response with pagination details
        $response = [
            'ads' => $ads,
            'pagination' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'next_page' => $data->nextPageUrl(),
                'prev_page' => $data->previousPageUrl(),
            ],
        ];

        return $this->success($response, 'Ads retrieved successfully');
    }

    private function sendNotifyMobile($token, $data): void
    {
        try {
            $factory = (new Factory)->withServiceAccount(storage_path('app/sailor-hub-firebase-adminsdk-jgrst-80deb12f8d.json'));
            $messaging = $factory->createMessaging();
            $notification = FirebaseNotification::create($data['message'], Str::limit($data['description'], 100));


            $message = CloudMessage::withTarget('token', $token)
                ->withNotification($notification)
                ->withData([
                    'ad_id' => $data['id'],
                ]);
            $messaging->send($message);
        }catch (\Exception $exception){
            Log::error($exception->getMessage());
        }
    }
}
