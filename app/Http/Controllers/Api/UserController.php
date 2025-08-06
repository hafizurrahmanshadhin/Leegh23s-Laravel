<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UserSocialLinks;
use Illuminate\Support\Facades\Validator;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Tymon\JWTAuth\Facades\JWTAuth;

class UserController extends Controller
{
    use ApiResponse;

    /**
     * Fetch User data based on user_id
     *
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function userData() {

        $user = auth()->user();

        if (!$user) {
            return $this->error([], 'User not authenticated', 401);
        }

        return $this->success($user, 'User data fetched successfully', 200);
    }

    /**
     * Update User Infromation
     *
     * @param  \Illuminate\Http\Request  $request  The HTTP request with the register query.
     * @return \Illuminate\Http\JsonResponse  JSON response with success or error.
     */

    public function userUpdate(Request $request, int $id) {

        $validator = Validator::make($request->all(), [
            'avatar' => 'nullable|image|mimes:jpeg,png,gif|max:5120',
            'name' => 'required|string|max:255',
            'boat_name' => 'required|string|max:255',
            'number' => 'required|numeric',
            'address' => 'required|string',
            'bio' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 422);
        }

        try {
            // Find the user by ID
            $user = User::findOrFail($id);

            // If user is not found, return an error response
            if (!$user) {
                return $this->error([], "User not authenticated", 401);
            }

            if ($request->hasFile('avatar')) {

                if ($user->avatar) {
                    $previousImagePath = public_path($user->avatar);
                    if (file_exists($previousImagePath)) {
                        unlink($previousImagePath);
                    }
                }

                $image                        = $request->file('avatar');
                $imageName                    = uploadImage($image, 'User/Avatar');
            } else {
                $imageName = $user->avatar;
            }

            $user->name = $request->name;
            $user->boat_name = $request->boat_name;
            $user->number = $request->number;
            $user->address = $request->address;
            $user->bio = $request->bio;
            $user->avatar = $imageName;

            $user->save();

            return $this->success($user, 'User updated successfully', '200');
        } catch (\Exception $e) {
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * Logout the authenticated user's account
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse JSON response with success or error.
     */
    public function logoutUser() {

        try {
            auth()->guard('api')->logout();

            return $this->success([], 'Successfully logged out', '200');
        } catch (\Exception $e) {
            return $this->error([], $e->getMessage(), 500);
        }


    }

    /**
     * Delete the authenticated user's account
     *
     * @return \Illuminate\Http\JsonResponse JSON response with success or error.
     */

    public function deleteUser() {
        try {
            // Get the authenticated user
            $user = auth()->user();

            if (!$user) {
                return $this->error([], "User not authenticated", 401);
            }

            // Delete the user's avatar if it exists
            if ($user->avatar) {
                $previousImagePath = public_path($user->avatar);
                if (file_exists($previousImagePath)) {
                    unlink($previousImagePath);
                }
            }

            // Delete the user
            $user->delete();

            return $this->success([], 'User deleted successfully', '200');
        } catch (\Exception $e) {
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * Change authenticated user Password
     *
     * @return \Illuminate\Http\JsonResponse JSON response with success or error.
     */

    public function changePassword(Request $request) {

        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 422);
        }

        try {
            // Get the authenticated user
            $user = auth()->user();

            if (!$user) {
                return $this->error([], "User not authenticated", 401);
            }

            // Check if the current password is correct
            if (!Hash::check($request->current_password, $user->password)) {
                return $this->error([], 'Current password is incorrect', 403);
            }

            // Update the user's password
            $user->password = Hash::make($request->password); // Hash the new password
            $user->save(); // Save the changes

            // Return a success response
            return $this->success($user, 'Password changed successfully', 200);
        } catch (\Exception $e) {
            // Handle any exceptions and return an error response
            return $this->error([], $e->getMessage(), 500);
        }
    }

    /**
     * Add User Social Links
     *
     * @return \Illuminate\Http\JsonResponse JSON response with success or error.
     */

    public function userSocialLinksAdd(Request $request) {

        $validator = Validator::make($request->all(), [
            'social_name' => [
                'required',
                'string',
                Rule::in(['instagram', 'facebook', 'youtube', 'tiktok', 'linkedin']), // Restrict to specific values
            ],
            'social_link' => [
                'required',
                'string',
                'url',
            ],
        ]);

        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 422);
        }

        try {
            // Get the authenticated user
            $user = auth()->user();

            if (!$user) {
                return $this->error([], "User not authenticated", 401);
            }

            // Check if the user already has the social link
            $existingLink = UserSocialLinks::where('user_id', $user->id)
                                           ->where('social_name', $request->social_name)
                                           ->first();

            if ($existingLink) {
                return $this->error([], "You have already added this social link.", 409); // Conflict status
            }

            // Create the new social link
            $social_link = UserSocialLinks::create([
                'user_id' => $user->id,
                'social_name' => $request->social_name,
                'social_link' => $request->social_link,
            ]);

            // Return a success response
            return $this->success($social_link, 'Social Link Added Successfully', 200);
        } catch (\Exception $e) {
            // Handle any exceptions and return an error response
            return $this->error([], $e->getMessage(), 500);
        }
    }

    public function userSocialLinks() {
        // Get the authenticated user
        $user = auth()->user();

        if (!$user) {
            return $this->error([], "User not authenticated", 401);
        }

        $social_links = UserSocialLinks::where('user_id', $user->id)->get();

        // Return a success response
        return $this->success($social_links, 'User Social Links fetched successfully', 200);
    }
}
