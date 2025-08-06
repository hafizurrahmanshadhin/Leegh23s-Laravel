<?php

use App\Http\Controllers\Api\AdController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\BookmarkController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\FirebaseTokenController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SearchConroller;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\SubcategoryController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

//Social Login
Route::post('/social-login', [SocialAuthController::class, 'socialLogin']);

//Register API
Route::controller(RegisterController::class)->prefix('users/register')->group(function () {
    // User Register
    Route::post('/', 'userRegister');

    // Verify OTP
    Route::post('/otp-verify', 'otpVarify');

    // Resend OTP
    Route::post('/otp-resend', 'otpResend');

    //  Save Address -- create by Asif
    Route::post('/save-address', 'saveAddress');
});

//Login API
Route::controller(LoginController::class)->prefix('users/login')->group(function () {

    // User Login
    Route::post('/', 'userLogin');

    // Verify Email
    Route::post('/email-verify', 'emailVarify');

    // Resend OTP
    Route::post('/otp-resend', 'otpResend');

    // Verify OTP
    Route::post('/otp-verify', 'otpVarify');

    //Reset Password
    Route::post('/reset-password', 'resetPassword');
});

Route::group(['middleware' => ['jwt.verify']], function () {

    // SetProfile Picture
    Route::post('users/register/set/profile-picture', [RegisterController::class, 'setProfilePicture']);

    //User
    Route::get('/users/data', [UserController::class, 'userData']);
    Route::post('/users/update/{id}', [UserController::class, 'userUpdate']);
    Route::post('/users/change/password', [UserController::class, 'changePassword']);
    Route::post('/users/logout', [UserController::class, 'logoutUser']);
    Route::delete('/users/delete', [UserController::class, 'deleteUser']);

    //User Social Links
    Route::post('/user/social-links/add', [UserController::class, 'userSocialLinksAdd']);
    Route::get('/user/social-links', [UserController::class, 'userSocialLinks']);

    //Category API
    Route::get('/categorys', [CategoryController::class, 'categoryAll']);

    //Category API
    Route::get('/subcategorys', [SubcategoryController::class, 'subcategoryAll']);
    Route::get('/subcategorys/{category_id}', [SubcategoryController::class, 'subcategoryUnderCategory']);

    //Create Ad
    Route::post('/ad/create', [AdController::class, 'store']);

    //Edit Ad
    Route::post('/ad/edit/{id}', [AdController::class, 'edit']);

    //Delete Ad
    Route::delete('/ad/delete/{id}', [AdController::class, 'deleteAd']);

    //My Ad
    Route::get('/my/items/ads', [AdController::class, 'myAdItems']);
    Route::get('/my/service/ads', [AdController::class, 'myAdService']);

    //Ad API Under each category
    Route::get('/items/ads/latitude/{latitude}/longitude/{longitude}/radius/{radius?}', [AdController::class, 'itemAds']);
    Route::get('/boats/ads/latitude/{latitude}/longitude/{longitude}/radius/{radius?}', [AdController::class, 'boatsAds']);
    Route::get('/jobs/ads/latitude/{latitude}/longitude/{longitude}/radius/{radius?}', [AdController::class, 'jobsAds']);
    Route::get('/services/ads/latitude/{latitude}/longitude/{longitude}/radius/{radius?}', [AdController::class, 'servicesAds']);
    Route::get('/crew/ads/latitude/{latitude}/longitude/{longitude}/radius/{radius?}', [AdController::class, 'crewAds']);

    //Ad API Under category & subcategory
    Route::get('/category/{categoryId}/subcategory/{subcategoryId?}/ads', [AdController::class, 'adsUnderCategoryAndSubCategory'])
        ->where('subcategoryId', '.*'); // This will match any string including an empty one

    //Single AD
    Route::get('/single/{id}/ad', [AdController::class, 'singleAd']);

    // Route to add/remove a product from favorites
    Route::post('/bookmark/toggle', [BookmarkController::class, 'toggleBookmark']);
    Route::get('/bookmarks', [BookmarkController::class, 'getBookmarks']);
    Route::get('/bookmarks/{id}', [BookmarkController::class, 'getBookmarksUnderACategory']);

    //Search Ad
    Route::post('/search/ad', [SearchConroller::class, 'searchAd']);

    //Notification API
    Route::get('/notifications', [NotificationController::class, 'index']);

    // Firebase Token Module
    Route::post("firebase/token/add", [FirebaseTokenController::class, "store"]);
    Route::post("firebase/token/get", [FirebaseTokenController::class, "getToken"]);
    Route::post("firebase/token/detele", [FirebaseTokenController::class, "deleteToken"]);

    Route::get('/messages/{user}', [ChatController::class, 'getMessages']);
    Route::post('/messages/{user}', [ChatController::class, 'sendMessage']);
});
