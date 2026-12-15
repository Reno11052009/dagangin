<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CheckoutApiController;
use App\Http\Controllers\Api\InvoiceApiController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\Api\CategoryApiController;
use App\Http\Controllers\Api\OrderHistoryApiController;
use App\Http\Controllers\Api\SellerApiController;
use App\Http\Controllers\Api\SellerProductController;
use App\Http\Controllers\Api\SellerOrderController;
use App\Http\Controllers\Api\SellerDashboardController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\AddressApiController;
use App\Http\Controllers\Api\ShippingApiController;
use App\Http\Controllers\Api\ReviewApiController;
use App\Http\Controllers\Api\WishlistApiController;
use App\Http\Controllers\Api\VoucherApiController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\CartApiController;
use App\Http\Controllers\Api\WithdrawalApiController;
use App\Http\Controllers\Api\SellerVoucherApiController;
use App\Http\Controllers\Api\SellerStorefrontApiController;
use App\Http\Controllers\Api\ReturnApiController;
use App\Http\Controllers\Api\AdminReturnApiController;
use App\Http\Controllers\Api\AdminVoucherApiController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductApiController::class, 'index']);
Route::get('/products/{id}', [ProductApiController::class, 'show'])->whereUuid('id');
Route::get('/products-search', [ProductApiController::class, 'search']);
Route::get('/products/{id}/similar', [ProductApiController::class, 'similar'])->whereUuid('id');
Route::get('/sellers/{sellerId}', [SellerStorefrontApiController::class, 'show'])->whereNumber('sellerId');
Route::get('/sellers/{sellerId}/products', [SellerStorefrontApiController::class, 'products'])->whereNumber('sellerId');

Route::get('/categories', [CategoryApiController::class, 'index']);

// Ulasan produk (publik untuk membaca)
Route::get('/products/{id}/reviews', [ReviewApiController::class, 'index'])->whereUuid('id');

// Wilayah (data master RajaOngkir yang sudah disinkronkan ke database)
Route::get('/locations/provinces', [LocationApiController::class, 'provinces']);
Route::get('/locations/cities', [LocationApiController::class, 'cities']);

Route::post('/auth/register', [AuthApiController::class, 'register'])->middleware('throttle:5,1');
Route::post('/auth/login', [AuthApiController::class, 'login'])->middleware('throttle:5,1');
Route::post('/auth/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:3,1');
Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1');

Route::middleware('auth.api_token')->group(function () {
    Route::get('/auth/me', [AuthApiController::class, 'me']);
    Route::post('/auth/profile', [AuthApiController::class, 'updateProfile']);
    Route::post('/auth/email/resend', [AuthApiController::class, 'resendVerification'])->middleware('throttle:6,1');
    Route::post('/auth/logout', [AuthApiController::class, 'logout']);
    Route::delete('/auth/account', [AuthApiController::class, 'deleteAccount']);

    // Keranjang
    Route::get('/cart', [CartApiController::class, 'index']);
    Route::post('/cart', [CartApiController::class, 'store']);
    Route::post('/cart/{id}', [CartApiController::class, 'update']);
    Route::delete('/cart/{id}', [CartApiController::class, 'destroy'])->whereNumber('id');
    Route::post('/cart/clear', [CartApiController::class, 'clear']);

    // Alamat pengiriman pembeli
    Route::get('/addresses', [AddressApiController::class, 'index']);
    Route::post('/addresses', [AddressApiController::class, 'store']);
    Route::post('/addresses/{id}', [AddressApiController::class, 'update'])->whereNumber('id');
    Route::delete('/addresses/{id}', [AddressApiController::class, 'destroy'])->whereNumber('id');
    Route::post('/addresses/{id}/default', [AddressApiController::class, 'setDefault'])->whereNumber('id');

    // Perhitungan ongkos kirim
    Route::post('/shipping/cost', [ShippingApiController::class, 'cost']);

    // Validasi voucher
    Route::post('/vouchers/check', [VoucherApiController::class, 'check'])->middleware('throttle:20,1');

    // Ulasan produk (menulis butuh login)
    Route::post('/products/{id}/reviews', [ReviewApiController::class, 'store'])->whereUuid('id');

    // Favorit / wishlist
    Route::get('/wishlists', [WishlistApiController::class, 'index']);
    Route::get('/recommendations', [ProductApiController::class, 'recommendations']);
    Route::get('/wishlists/ids', [WishlistApiController::class, 'ids']);
    Route::post('/wishlists/{productId}', [WishlistApiController::class, 'toggle'])->whereUuid('productId');

    // Notifikasi
    Route::get('/notifications', [NotificationApiController::class, 'index']);
    Route::get('/notifications/preferences', [NotificationApiController::class, 'preferences']);
    Route::put('/notifications/preferences', [NotificationApiController::class, 'updatePreferences']);
    Route::get('/notifications/unread-count', [NotificationApiController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationApiController::class, 'markAllAsRead']);
    Route::post('/notifications/{id}/read', [NotificationApiController::class, 'markAsRead']);

    Route::post('/checkout', CheckoutApiController::class);
    Route::get('/invoices/{invoice}', [InvoiceApiController::class, 'show']);
    Route::get('/invoices/{invoice}/pdf', [InvoiceApiController::class, 'downloadPdf']);
    Route::get('/orders', [OrderHistoryApiController::class, 'index']);
    Route::post('/orders/{invoice}/cancel', [OrderHistoryApiController::class, 'cancel']);
    Route::post('/orders/{invoice}/confirm', [OrderHistoryApiController::class, 'confirm']);
    Route::get('/orders/{invoice}/tracking', [OrderHistoryApiController::class, 'tracking']);
    Route::get('/returns', [ReturnApiController::class, 'index']);
    Route::post('/orders/{id}/return', [ReturnApiController::class, 'store']);

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/returns', [AdminReturnApiController::class, 'index']);
        Route::put('/returns/{orderReturn}', [AdminReturnApiController::class, 'update'])->whereNumber('orderReturn');
        Route::post('/returns/{orderReturn}/refund', [AdminReturnApiController::class, 'refund'])->whereNumber('orderReturn');
        Route::get('/vouchers', [AdminVoucherApiController::class, 'index']);
        Route::post('/vouchers', [AdminVoucherApiController::class, 'store']);
        Route::delete('/vouchers/{id}', [AdminVoucherApiController::class, 'destroy'])->whereNumber('id');
    });
    
    // Seller
    Route::post('/seller/register', [SellerApiController::class, 'register']);
    Route::middleware('seller')->group(function () {
        Route::get('/seller/products', [SellerProductController::class, 'index']);
        Route::post('/seller/products', [SellerProductController::class, 'store']);
        Route::post('/seller/products/{id}', [SellerProductController::class, 'update'])->whereUuid('id');
        Route::delete('/seller/products/{id}', [SellerProductController::class, 'destroy'])->whereUuid('id');
        Route::delete('/seller/products/{id}/images/{imageId}', [SellerProductController::class, 'destroyImage'])->whereUuid('id')->whereNumber('imageId');
        Route::get('/seller/orders', [SellerOrderController::class, 'index']);
        Route::post('/seller/orders/{invoice}/status', [SellerOrderController::class, 'updateStatus']);
        Route::get('/seller/dashboard', [SellerDashboardController::class, 'index']);
        Route::get('/seller/withdrawals', [WithdrawalApiController::class, 'index']);
        Route::post('/seller/withdrawals', [WithdrawalApiController::class, 'store']);
        Route::get('/seller/vouchers', [SellerVoucherApiController::class, 'index']);
        Route::post('/seller/vouchers', [SellerVoucherApiController::class, 'store']);
        Route::delete('/seller/vouchers/{id}', [SellerVoucherApiController::class, 'destroy'])->whereNumber('id');
        Route::post('/seller/reviews/{review}/reply', [ReviewApiController::class, 'reply'])->whereNumber('review');
    });

    // Chats
    Route::get('/chat/contacts', [ChatController::class, 'contacts']);
    Route::get('/chat/{contactId}', [ChatController::class, 'history'])->whereUuid('contactId');
    Route::post('/chat/{contactId}', [ChatController::class, 'send'])->whereUuid('contactId');
});
