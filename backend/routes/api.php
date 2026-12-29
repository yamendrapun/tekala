<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\PhotoCreditController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductIdeaController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\StatusController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\RefuseDemoAccount;
use Illuminate\Support\Facades\Route;

// Every address here starts with /api/v1
Route::get('status', StatusController::class);

Route::get('categories', [CategoryController::class, 'index']);
Route::get('products', [ProductController::class, 'index']);
Route::get('products/{slug}', [ProductController::class, 'show']);
Route::get('products/{slug}/reviews', [ReviewController::class, 'index']);
Route::get('product-ideas', [ProductIdeaController::class, 'index']);
Route::get('photo-credits', PhotoCreditController::class);
Route::post('cart/quote', [CartController::class, 'quote']);

Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
    Route::post('register', 'register')->middleware('throttle:register');
    Route::post('login', 'login')->middleware('throttle:login');
    Route::post('refresh', 'refresh');
    Route::post('logout', 'logout');
});

Route::prefix('auth')->controller(PasswordController::class)->middleware('throttle:password')->group(function (): void {
    Route::post('forgot-password', 'forgot');
    Route::post('reset-password', 'reset');
});

Route::middleware('auth')->group(function (): void {
    Route::get('me', [MeController::class, 'show']);
    Route::patch('me', [MeController::class, 'update'])->middleware([RefuseDemoAccount::class, 'throttle:password']);
    Route::delete('me', [MeController::class, 'destroy'])->middleware([RefuseDemoAccount::class, 'throttle:password']);

    // Visitors of the live demo share one account, and must not find each other's addresses there
    Route::prefix('addresses')->controller(AddressController::class)->middleware(RefuseDemoAccount::class)->group(function (): void {
        Route::get('', 'index');
        Route::post('', 'store');
        Route::patch('{id}', 'update')->whereNumber('id');
        Route::delete('{id}', 'destroy')->whereNumber('id');
    });

    Route::prefix('orders')->controller(OrderController::class)->group(function (): void {
        Route::get('', 'index');
        Route::post('', 'store')->middleware('throttle:order');
        Route::get('{number}', 'show');
        Route::post('{number}/payment', 'pay');
        Route::post('{number}/cancel', 'cancel');
    });

    Route::post('products/{slug}/reviews', [ReviewController::class, 'store']);
    Route::patch('reviews/{id}', [ReviewController::class, 'update'])->whereNumber('id');
    Route::delete('reviews/{id}', [ReviewController::class, 'destroy'])->whereNumber('id');

    Route::put('product-ideas/{id}/vote', [ProductIdeaController::class, 'vote'])->whereNumber('id');
    Route::delete('product-ideas/{id}/vote', [ProductIdeaController::class, 'unvote'])->whereNumber('id');

    Route::prefix('admin')->middleware([EnsureAdmin::class, RefuseDemoAccount::class])->group(function (): void {
        Route::get('overview', Admin\OverviewController::class);

        Route::prefix('categories')->controller(Admin\CategoryController::class)->group(function (): void {
            Route::get('', 'index');
            Route::post('', 'store');
            Route::patch('{id}', 'update')->whereNumber('id');
            Route::delete('{id}', 'destroy')->whereNumber('id');
        });

        Route::prefix('products')->controller(Admin\ProductController::class)->group(function (): void {
            Route::get('', 'index');
            Route::post('', 'store');
            Route::get('{id}', 'show')->whereNumber('id');
            Route::patch('{id}', 'update')->whereNumber('id');
            Route::delete('{id}', 'destroy')->whereNumber('id');
        });

        Route::prefix('products/{id}/stock')->controller(Admin\StockController::class)->group(function (): void {
            Route::get('', 'index')->whereNumber('id');
            Route::post('', 'store')->whereNumber('id');
        });

        Route::post('products/{id}/images', [Admin\ProductImageController::class, 'store'])->whereNumber('id');
        Route::patch('images/{id}', [Admin\ProductImageController::class, 'update'])->whereNumber('id');
        Route::delete('images/{id}', [Admin\ProductImageController::class, 'destroy'])->whereNumber('id');

        Route::prefix('orders')->controller(Admin\OrderController::class)->group(function (): void {
            Route::get('', 'index');
            Route::get('{number}', 'show');
            Route::post('{number}/ship', 'ship');
            Route::post('{number}/cancel', 'cancel');
        });

        Route::get('reviews', [Admin\ReviewController::class, 'index']);
        Route::delete('reviews/{id}', [Admin\ReviewController::class, 'destroy'])->whereNumber('id');

        Route::prefix('product-ideas')->controller(Admin\ProductIdeaController::class)->group(function (): void {
            Route::get('', 'index');
            Route::post('', 'store');
            Route::get('{id}', 'show')->whereNumber('id');
            Route::patch('{id}', 'update')->whereNumber('id');
            Route::delete('{id}', 'destroy')->whereNumber('id');
            Route::post('{id}/image', 'savePicture')->whereNumber('id');
            Route::delete('{id}/image', 'deletePicture')->whereNumber('id');
        });
    });
});

// Not limited, because Stripe may report many payments at once. The signature protects it.
Route::post('stripe/webhook', StripeWebhookController::class)->withoutMiddleware('throttle:api');
