<?php

use Illuminate\Support\Facades\Route;

// Controllers
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\FilterController;
use App\Http\Controllers\FilterOptionController;
use App\Http\Controllers\ProductFilterController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderItemController;
use App\Http\Controllers\OrderStatusLogController;
use App\Http\Controllers\CartItemController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CouponUserController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\CheckoutController;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES (NO AUTH REQUIRED)
|--------------------------------------------------------------------------
*/

// Register/Login
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

//Admin Login
Route::post('/admin/login', [AuthController::class, 'adminLogin']);


// Forgot/Reset Password
Route::post('/password/forgot', [PasswordResetController::class, 'forgotPassword']);
Route::post('/password/reset', [PasswordResetController::class, 'resetPassword']);

//Forgot/Reset Password
Route::post('/admin/password/forgot', [PasswordResetController::class, 'AdminforgotPassword']);
Route::post('/admin/password/reset', [PasswordResetController::class, 'AdminresetPassword']);

// Email verification
Route::get('/email/verify/{id}', [AuthController::class, 'verifyEmail'])->name('verify.email');
Route::post('/email/resend', [AuthController::class, 'resendVerificationByEmail']);

/*
|--------------------------------------------------------------------------
| GUEST CART & WISHLIST (SESSION USER)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {

    // CART (Guest / User)
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartItemController::class, 'index']);
        Route::post('/', [CartItemController::class, 'store']);
        Route::put('{id}', [CartItemController::class, 'update']);
        Route::delete('{id}', [CartItemController::class, 'destroy']);

        // Clear cart (guest or user)
        Route::delete('clear/{key}', [CartItemController::class, 'clearCart']);
    });

    // WISHLIST (Guest / User)
    Route::prefix('wishlist')->group(function () {
        Route::get('/', [WishlistController::class, 'index']);
        Route::post('/', [WishlistController::class, 'store']);
        Route::delete('{id}', [WishlistController::class, 'destroy']);

        // Clear wishlist
        Route::delete('clear/{key}', [WishlistController::class, 'clear']);
    });
        
});
Route::get('categories/tree', [CategoryController::class, 'categoryTree']);

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES (JWT AUTH REQUIRED)
|--------------------------------------------------------------------------
*/
Route::middleware(['jwt.auth'])->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('v1')->group(function () {

        /*
        |------------------------------------------------------------------
        | ORDERS (Customer, Manager, Employee, Admin)
        |------------------------------------------------------------------
        */
        Route::prefix('orders')->group(function () {
            Route::get('/', [OrderController::class, 'index']);
            Route::post('/', [OrderController::class, 'store']);
            Route::get('{id}', [OrderController::class, 'show']);
            Route::put('{id}', [OrderController::class, 'update']);
            Route::delete('{id}', [OrderController::class, 'destroy']);

            // STATUS LOGS
            Route::prefix('{orderId}/logs')->group(function () {
                Route::get('/', [OrderStatusLogController::class, 'index']);
                Route::get('{logId}', [OrderStatusLogController::class, 'show']);
                Route::delete('{logId}', [OrderStatusLogController::class, 'destroy']);
            });
        });

        // Route::prefix('order-items')->group(function () {
        //     Route::get('/', [OrderItemController::class, 'index']);
        //     Route::post('/', [OrderItemController::class, 'store']);
        //     Route::get('{id}', [OrderItemController::class, 'show']);
        //     Route::put('{id}', [OrderItemController::class, 'update']);
        //     Route::delete('{id}', [OrderItemController::class, 'destroy']);
        // });

        /*
        |------------------------------------------------------------------
        | CHECKOUT - COUPONS
        |------------------------------------------------------------------
        */
        Route::prefix('checkout')->group(function () {
            Route::post('apply', [CouponController::class, 'apply']);
            Route::delete('remove', [CouponController::class, 'removeCoupon']);
        });


        /*
        |------------------------------------------------------------------
        | PAYMENTS
        |------------------------------------------------------------------
        */
        Route::prefix('payments')->group(function () {
            Route::post('initiate', [PaymentController::class, 'initiate']);
            Route::post('callback', [PaymentController::class, 'callback']);
            Route::get('status/{orderId}', [PaymentController::class, 'status']);
        });

    });

});


/*
|--------------------------------------------------------------------------
| CUSTOMER ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['jwt.auth', 'role:customer'])->group(function () {
    Route::prefix('v1')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index']);

        // Addresses
        Route::get('/addresses', [AddressController::class, 'index']);
        Route::post('/addresses', [AddressController::class, 'store']);
        Route::put('/addresses/{id}', [AddressController::class, 'update']);
        Route::delete('/addresses/{id}', [AddressController::class, 'destroy']);
        Route::post('/addresses/{id}/set-active', [AddressController::class, 'setActiveAddress']);

        // Filters & Filtering Products
        Route::get('/filters', [FilterController::class,'index']);
        Route::get('/filters/{filter}/options', [FilterOptionController::class,'index']);
        Route::get('/products/filter', [FilterController::class,'filteredProducts']);
    });
});


/*
|--------------------------------------------------------------------------
| ADMIN / MANAGER / EMPLOYEE ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['jwt.auth', 'role:superadmin|manager|employee'])->group(function () {
    Route::prefix('v1')->group(function () {

        /*
        |------------------------------------------------------------------
        | CATEGORY CRUD
        |------------------------------------------------------------------
        */
        Route::prefix('categories')->group(function () {
            
            
            Route::get('/parents', [CategoryController::class, 'parentCategories']);
            Route::get('/parentsWithChild', [CategoryController::class, 'parentWithChildCategories']);
            Route::get('/second-level', [CategoryController::class, 'secondLevelCategories']);
            Route::get('/{category}/subcategories', [CategoryController::class, 'getSubCategories']);
            Route::post('/', [CategoryController::class, 'store']);
            Route::get('/{category}', [CategoryController::class, 'show']);
            Route::put('/{category}', [CategoryController::class, 'update']);
            Route::delete('/{category}', [CategoryController::class, 'destroy']);
            Route::patch('/{id}/active', [CategoryController::class, 'updateActive']);

        });

        /*
        |------------------------------------------------------------------
        | PRODUCT CRUD
        |------------------------------------------------------------------
        */
        Route::prefix('products')->group(function () {
            Route::get('/', [ProductController::class, 'index']);
            Route::get('{product}', [ProductController::class, 'show']);
            Route::post('/', [ProductController::class, 'store']);
            Route::put('{product}', [ProductController::class, 'update']);
            Route::delete('{product}', [ProductController::class, 'destroy']);
            Route::post('/status/{id}', [ProductController::class, 'updateStatus']);


            // PRODUCT IMAGES
            Route::get('{product}/images', [ProductImageController::class, 'index']);
            Route::post('images', [ProductImageController::class, 'store']);
            Route::post('{product}/images/{image}/primary', [ProductImageController::class, 'setPrimary']);
            Route::post('{product}/images/reorder', [ProductImageController::class, 'reorder']);
            Route::put('images/{id}', [ProductImageController::class, 'update']);
            Route::delete('images/{id}', [ProductImageController::class, 'destroy']);

            // PRODUCT VARIANTS
            Route::get('{product}/variants', [ProductVariantController::class, 'index']);
            Route::get('{product}/variants/{variantId}', [ProductVariantController::class, 'show']);
            Route::post('{product}/variants', [ProductVariantController::class, 'store']);
            Route::put('{product}/variants/{variant}', [ProductVariantController::class, 'update']);
            Route::delete('{product}/variants/{variantId}', [ProductVariantController::class, 'destroy']);

            // Assign Filters
            Route::post('{product}/assign-filters', [ProductFilterController::class,'assign']);
        });

        /*
        |------------------------------------------------------------------
        | FILTER CRUD
        |------------------------------------------------------------------
        */
        Route::prefix('filters')->group(function () {
            Route::post('/', [FilterController::class,'store']);
            Route::put('{filter}', [FilterController::class,'update']);
            Route::delete('{filter}', [FilterController::class,'destroy']);

            Route::post('{filter}/options', [FilterOptionController::class,'store']);
            Route::put('options/{option}', [FilterOptionController::class,'update']);
            Route::delete('options/{option}', [FilterOptionController::class,'destroy']);
        });

         /*
        |------------------------------------------------------------------
        | COUPON CRUD (Admin)
        |------------------------------------------------------------------
        */
        Route::prefix('coupons')->group(function () {
            Route::get('/', [CouponController::class, 'index']);
            Route::post('/', [CouponController::class, 'store']);
            Route::get('{id}', [CouponController::class, 'show']);
            Route::put('{id}', [CouponController::class, 'update']);
            Route::delete('{id}', [CouponController::class, 'destroy']);
        });

        /*
        |------------------------------------------------------------------
        | COUPON-USER CRUD (Admin)
        |------------------------------------------------------------------
        */
        Route::prefix('coupon-users')->group(function () {
            Route::get('/', [CouponUserController::class, 'index']);
            Route::post('/', [CouponUserController::class, 'store']);
            Route::get('{id}', [CouponUserController::class, 'show']);
            Route::put('{id}', [CouponUserController::class, 'update']);
            Route::delete('{id}', [CouponUserController::class, 'destroy']);
        });

    });
});
