<?php

use App\Http\Controllers\ArTryOnController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BeautyBarController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WishlistController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Home page
Route::get('/', function () {
    $featuredProducts = Product::withAvg('reviews', 'rating')
        ->withCount('reviews')
        ->latest()
        ->take(6)
        ->get();

    $categories = [
        'Foundation',
        'Concealer',
        'Blush',
        'Bronzer',
        'Lipstick',
        'Cleanser',
        'Moisturizer',
        'Serum',
        'Sunscreen',
    ];

    return view('welcome', compact('featuredProducts', 'categories'));
})->name('home');

// Products
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{id}', [ProductController::class, 'show'])->name('products.show');

// AI Beauty Bar
Route::get('/beauty-bar', [BeautyBarController::class, 'index'])->name('beauty-bar');
Route::post('/beauty-bar/analyze', [BeautyBarController::class, 'analyze'])->name('beauty-bar.analyze');

// AI Beauty Bar - realtime webcam session (original face_landmarks.py engine)
Route::post('/beauty-bar/live/start', [BeautyBarController::class, 'startLive'])->name('beauty-bar.live.start');
Route::get('/beauty-bar/live/status', [BeautyBarController::class, 'liveStatus'])->name('beauty-bar.live.status');
Route::post('/beauty-bar/live/stop', [BeautyBarController::class, 'stopLive'])->name('beauty-bar.live.stop');
Route::get('/beauty-bar/live/results', [BeautyBarController::class, 'liveResults'])->name('beauty-bar.live.results');
Route::post('/beauty-bar/tryon/start',   [BeautyBarController::class, 'startTryOn'])->name('beauty-bar.tryon.start');
Route::get('/beauty-bar/tryon/status',   [BeautyBarController::class, 'tryOnStatus'])->name('beauty-bar.tryon.status');
Route::post('/beauty-bar/tryon/command', [BeautyBarController::class, 'tryOnCommand'])->name('beauty-bar.tryon.command');
Route::post('/beauty-bar/tryon/stop',    [BeautyBarController::class, 'stopTryOn'])->name('beauty-bar.tryon.stop');

// AR Try-On (live lipstick try-on + 3D lipstick in AR)
Route::get('/ar-tryon', [ArTryOnController::class, 'index'])->name('ar.tryon');
Route::get('/ar/lipstick.glb', [ArTryOnController::class, 'model'])->name('ar.model');

// Authentication (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profile & Beauty Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile/beauty-profile', [ProfileController::class, 'updateBeautyProfile'])->name('profile.beauty-profile.update');

    // Reviews
    Route::post('/products/{id}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    // Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/products/{id}/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/products/{id}/wishlist', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
    Route::post('/products/{id}/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

