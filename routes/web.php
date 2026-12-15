<?php

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SneakerController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\ShippingWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shop\AccountOrderController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\LocationApiController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\ReviewController as ShopReviewController;
use App\Http\Controllers\Shop\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. PHÂN HỆ KHÁCH HÀNG (STOREFRONT)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('shop.home');

// [TV 4] Danh sách lọc sản phẩm, chi tiết giày, tìm kiếm live AJAX, Wishlist & Review
Route::get('/sneakers', [ProductController::class, 'index'])->name('shop.products.index');
Route::get('/sneakers/{sneaker:slug}', [ProductController::class, 'show'])
    ->where('sneaker', '[a-z0-9-]+')
    ->name('shop.products.show');
Route::get('/api/sneakers/search', [ProductController::class, 'ajaxSearch'])
    ->middleware('throttle:60,1')
    ->name('api.sneakers.search');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('shop.wishlist.index');
    Route::post('/wishlist/toggle/{sneaker}', [WishlistController::class, 'toggle'])
        ->whereNumber('sneaker')
        ->name('shop.wishlist.toggle');
    Route::post('/sneakers/{sneaker}/reviews', [ShopReviewController::class, 'store'])
        ->whereNumber('sneaker')
        ->name('shop.reviews.store');
});

// [TV 5] Giỏ hàng AJAX, Checkout + API Hành chính VN & Đơn hàng của khách (OrderPolicy)
Route::prefix('cart')->middleware('active')->name('shop.cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/add', [CartController::class, 'add'])->name('add');
    Route::patch('/update', [CartController::class, 'update'])->name('update');
    Route::delete('/remove/{key}', [CartController::class, 'remove'])->name('remove');
    Route::post('/coupon', [CartController::class, 'applyCoupon'])->name('coupon');
    Route::delete('/coupon', [CartController::class, 'removeCoupon'])->name('coupon.remove');
});

Route::prefix('api/locations')->middleware('throttle:60,1')->name('api.locations.')->group(function () {
    Route::get('/provinces', [LocationApiController::class, 'provinces'])->name('provinces');
    Route::get('/wards/{code}', [LocationApiController::class, 'wards'])->whereNumber('code')->name('wards');
});

Route::post('/api/webhooks/shipping', [ShippingWebhookController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('api.webhooks.shipping');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('shop.checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('shop.checkout.store');
    Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->whereNumber('order')->name('shop.checkout.success');

    Route::get('/my-orders', [AccountOrderController::class, 'index'])->name('shop.orders.index');
    Route::get('/my-orders/{order}', [AccountOrderController::class, 'show'])->whereNumber('order')->name('shop.orders.show');
    Route::post('/my-orders/{order}/cancel', [AccountOrderController::class, 'cancel'])->whereNumber('order')->name('shop.orders.cancel');
});

/*
|--------------------------------------------------------------------------
| 2. ĐIỀU HƯỚNG SAU ĐĂNG NHẬP & HỒ SƠ CÁ NHÂN (BREEZE)
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', function () {
    return auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('shop.home');
})->middleware(['auth', 'active', 'verified'])->name('dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| 3. PHÂN HỆ QUẢN TRỊ VIÊN (ADMIN PANEL - YÊU CẦU AUTH + ROLE:ADMIN)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // [TV 2] CRUD Sneaker + Biến thể + Gallery + Thùng rác SoftDeletes
        Route::resource('sneakers', SneakerController::class)->whereNumber('sneaker');
        Route::post('sneakers/{id}/restore', [SneakerController::class, 'restore'])
            ->whereNumber('id')
            ->name('sneakers.restore');
        Route::delete('sneakers/{id}/force', [SneakerController::class, 'forceDelete'])
            ->whereNumber('id')
            ->name('sneakers.force-delete');
        Route::delete('sneakers/{sneaker}/images/{image}', [SneakerController::class, 'destroyImage'])
            ->whereNumber(['sneaker', 'image'])
            ->name('sneakers.images.destroy');

        // [TV 3] CRUD Thương hiệu, Danh mục, Banner, Mã giảm giá, User & Review
        Route::resource('brands', BrandController::class)->except(['show']);
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('banners', BannerController::class)->except(['show']);
        Route::patch('banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('banners.toggle');
        Route::resource('coupons', CouponController::class)->except(['show']);
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle');
        Route::get('reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}/toggle', [AdminReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

        // [TV 5] Quản lý Đơn hàng Admin
        Route::resource('orders', AdminOrderController::class)->only(['index', 'show', 'update']);
    });

require __DIR__.'/auth.php';
