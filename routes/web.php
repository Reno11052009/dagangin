<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SellerRegistrationController;
use App\Http\Controllers\SellerStoreController;
use App\Http\Controllers\SellerStorefrontController;
use App\Http\Controllers\SellerOrderController;
use App\Http\Controllers\SellerWithdrawalController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetWebController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ReturnController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\ChatController;
use App\Http\Middleware\EnsureUserIsSeller;
use Illuminate\Support\Facades\Route;

// routes/web.php
Route::get('/', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/autocomplete', [ProductController::class, 'autocomplete'])->name('products.autocomplete');
Route::get('/products/{id}', [ProductController::class, 'show'])->whereUuid('id')->name('products.show');
Route::get('/sellers/{seller}', [SellerStorefrontController::class, 'show'])->whereNumber('seller')->name('sellers.show');

//login & register seller
Route::middleware(['auth', 'active'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/register', [SellerRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [SellerRegistrationController::class, 'store'])->name('register.store');
    Route::get('/locations/provinces', [SellerRegistrationController::class, 'provinces'])->name('locations.provinces');
    Route::get('/locations/cities/{provinceCode}', [SellerRegistrationController::class, 'cities'])->name('locations.cities');
    Route::get('/locations/districts/{cityCode}', [SellerRegistrationController::class, 'districts'])->name('locations.districts');
    Route::middleware(EnsureUserIsSeller::class)->group(function () {
        Route::put('/profile', [SellerStoreController::class, 'updateProfile'])->name('profile.update');
        Route::get('/', [SellerStoreController::class, 'index'])->name('dashboard');
        Route::get('/orders', [SellerOrderController::class, 'index'])->name('orders');
        Route::put('/orders/{invoice}', [SellerOrderController::class, 'update'])->name('orders.update');
        Route::get('/withdrawals', [SellerWithdrawalController::class, 'index'])->name('withdrawals');
        Route::post('/withdrawals', [SellerWithdrawalController::class, 'store'])->name('withdrawals.store');
        Route::get('/products/create', [SellerStoreController::class, 'create'])->name('products.create');
        Route::post('/products', [SellerStoreController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [SellerStoreController::class, 'edit'])->whereUuid('product')->name('products.edit');
        Route::put('/products/{product}', [SellerStoreController::class, 'update'])->whereUuid('product')->name('products.update');
        Route::delete('/products/{product}', [SellerStoreController::class, 'destroy'])->whereUuid('product')->name('products.destroy');
        Route::post('/categories', [SellerStoreController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [SellerStoreController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [SellerStoreController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('/vouchers', [SellerStoreController::class, 'storeVoucher'])->name('vouchers.store');
        Route::delete('/vouchers/{voucher}', [SellerStoreController::class, 'destroyVoucher'])->whereNumber('voucher')->name('vouchers.destroy');
        Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply'])->whereNumber('review')->name('reviews.reply');
    });
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::delete('/account/sessions', [AccountController::class, 'revokeOtherSessions'])->name('account.sessions.revoke');
    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::get('/addresses/create', [AddressController::class, 'create'])->name('addresses.create');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::get('/addresses/{address}/edit', [AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::put('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])->whereUuid('product')->name('products.reviews.store');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{contact}', [ChatController::class, 'show'])->whereUuid('contact')->name('chat.show');
    Route::post('/chat/{contact}', [ChatController::class, 'send'])->whereUuid('contact')->name('chat.send');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/orders/{payment}/return', [ReturnController::class, 'store'])->name('orders.return');
});

Route::middleware(['auth', 'active', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::put('/products/{product}/toggle', [AdminController::class, 'toggleProduct'])->whereUuid('product')->name('products.toggle');
    Route::put('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->whereUuid('user')->name('users.toggle');
    Route::put('/withdrawals/{withdrawal}', [AdminController::class, 'updateWithdrawal'])->name('withdrawals.update');
    Route::put('/returns/{orderReturn}', [AdminController::class, 'updateReturn'])->name('returns.update');
    Route::post('/returns/{orderReturn}/refund', [AdminController::class, 'refundReturn'])->name('returns.refund');
    Route::post('/vouchers', [AdminController::class, 'storeVoucher'])->name('vouchers.store');
    Route::put('/vouchers/{voucher}/toggle', [AdminController::class, 'toggleVoucher'])->name('vouchers.toggle');
});

// Authentication routes
Route::get('/forgot-password', [PasswordResetWebController::class, 'requestForm'])->middleware('guest')->name('password.request');
Route::post('/forgot-password', [PasswordResetWebController::class, 'sendLink'])->middleware(['guest', 'throttle:3,1'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetWebController::class, 'resetForm'])->middleware('guest')->name('password.reset');
Route::post('/reset-password', [PasswordResetWebController::class, 'reset'])->middleware(['guest', 'throttle:5,1'])->name('password.update');
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register')->middleware('guest');
Route::post('/register', [AuthController::class, 'register'])->middleware(['guest', 'throttle:5,1'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Verifikasi email
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', function (Request $request) {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('products.index')
            : view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('products.index')->with('success', 'Email berhasil diverifikasi.');
    })->middleware('signed')->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('products.index');
        }
        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Tautan verifikasi email telah dikirim ulang.');
    })->middleware('throttle:6,1')->name('verification.send');
});

// Data wilayah untuk pilihan alamat & ongkir
Route::get('/locations/provinces', [LocationController::class, 'provinces'])->name('locations.provinces');
Route::get('/locations/cities', [LocationController::class, 'cities'])->name('locations.cities');

Route::prefix('cart')->name('cart.')->group(function () {
    Route::post('/add', [CartController::class, 'add'])->name('add');
    Route::post('/buy-now', [CartController::class, 'buyNow'])->name('buy-now');
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::put('/{id}', [CartController::class, 'update'])->name('update');
    Route::delete('/{id}', [CartController::class, 'remove'])->name('remove');
});

// Protected routes (require authentication)
Route::prefix('checkout')->name('checkout.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/', [CheckoutController::class, 'show'])->name('show');
    Route::post('/quantity', [CheckoutController::class, 'updateQuantity'])->name('quantity');
    Route::post('/shipping-cost', [CheckoutController::class, 'shippingCost'])->name('shipping-cost');
    Route::post('/voucher', [CheckoutController::class, 'checkVoucher'])->name('voucher');
    Route::post('/process', [CheckoutController::class, 'process'])->name('process');
});

// Order History routes (require authentication)
Route::prefix('orders')->name('orders.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/', [OrderHistoryController::class, 'index'])->name('index');
    Route::post('/{invoice}/cancel', [OrderHistoryController::class, 'cancel'])->name('cancel');
    Route::post('/{invoice}/confirm', [OrderHistoryController::class, 'confirm'])->name('confirm');
    Route::get('/{invoice}/tracking', [OrderHistoryController::class, 'tracking'])->name('tracking');
});

Route::prefix('payment')->name('payment.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/success', [CheckoutController::class, 'paymentSuccess'])->name('success');
    Route::get('/pending', [CheckoutController::class, 'paymentPending'])->name('pending');
    Route::get('/failed', [CheckoutController::class, 'paymentFailed'])->name('failed');
    Route::get('/print-pdf', [CheckoutController::class, 'printPaymentPdf'])->name('print-pdf');
    Route::get('/{id}', [CheckoutController::class, 'showPayment'])->name('show');
});

// Midtrans Callback (tidak perlu CSRF token)
Route::post('/payment/callback', [PaymentCallbackController::class, 'handle'])->withoutMiddleware('VerifyCsrfToken');
