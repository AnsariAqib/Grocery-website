<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\PromotionsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StoresController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Jay Tulsi Agency & Vinayak Stores
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::get('/stores', [StoresController::class, 'index'])->name('stores');
Route::get('/categories', [CategoriesController::class, 'index'])->name('categories');
// Both category pages deep-link their subcategory chips here as
// /products?category=…&variety=…, so this must stay registered.
Route::get('/products', [ProductsController::class, 'index'])->name('products');
// One product on its own page. Registered after /products so the grid keeps
// that exact path, and the slug never swallows it.
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('product');
Route::get('/b2b-categories', [CategoriesController::class, 'b2bIndex'])->name('b2b-categories');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::get('/cart', fn () => \Inertia\Inertia::render('Cart'))->name('cart');
Route::get('/checkout', fn (\App\Services\RazorpayService $razorpay) => \Inertia\Inertia::render('Checkout', [
    'razorpayEnabled' => $razorpay->isEnabled(),
]))->name('checkout');
Route::post('/checkout/order', [\App\Http\Controllers\OrderController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('checkout.store');
Route::post('/checkout/payment/verify', [\App\Http\Controllers\PaymentController::class, 'verify'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('checkout.payment.verify');
Route::post('/checkout/payment/failed', [\App\Http\Controllers\PaymentController::class, 'recordFailure'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('checkout.payment.failed');
Route::get('/privacy-policy', fn () => \Inertia\Inertia::render('PrivacyPolicy'))->name('privacy-policy');
Route::get('/terms-and-conditions', fn () => \Inertia\Inertia::render('TermsAndConditions'))->name('terms-and-conditions');
Route::get('/return-refund-policy', fn () => \Inertia\Inertia::render('ReturnRefundPolicy'))->name('return-refund-policy');
// Master catalogue PDFs (retail | b2b), uploaded from the admin panel.
Route::get('/catalogue/{type}/download', [CatalogueController::class, 'download'])->name('catalogue.download');
Route::post('/inquiry', [InquiryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('inquiry.store');
// Storefront user authentication (used by the profile login popup card).
Route::get('/login', fn () => redirect('/?login=1'))->name('login');
Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('auth.login');
Route::post('/auth/register/send-otp', [AuthController::class, 'sendRegisterOtp'])
    ->middleware('throttle:5,1')
    ->name('auth.register.send-otp');
Route::post('/auth/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('auth.register');
Route::post('/auth/forgot-password/send-otp', [AuthController::class, 'sendForgotPasswordOtp'])
    ->middleware('throttle:5,1')
    ->name('auth.forgot.send-otp');
Route::post('/auth/forgot-password/reset', [AuthController::class, 'resetPasswordWithOtp'])
    ->middleware('throttle:10,1')
    ->name('auth.forgot.reset');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::patch('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::post('/account/orders/{order}/cancel', [AccountController::class, 'cancelOrder'])->name('account.orders.cancel');
});
// Type-ahead for the header search box.
Route::get('/search/suggest', [SearchController::class, 'suggest'])
    ->middleware('throttle:60,1')
    ->name('search.suggest');

// Served by the app, not from public/, so both carry the live domain and the
// sitemap follows the catalogue.
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Fallback for hosts where the `public/storage` symlink is missing or disabled
// (e.g. shared hosting without shell access). When the symlink exists, the web
// server serves files directly before reaching Laravel.
Route::get('/storage/{path}', function (string $path) {
    if (str_contains($path, '..')) {
        abort(404);
    }

    $base = realpath(storage_path('app/public'));
    $full = $base !== false ? realpath($base.DIRECTORY_SEPARATOR.$path) : false;

    if ($base === false || $full === false || ! str_starts_with($full, $base.DIRECTORY_SEPARATOR) || ! is_file($full)) {
        abort(404);
    }

    return response()->file($full, [
        'Cache-Control' => 'public, max-age=604800',
    ]);
})->where('path', '.*')->name('storage.fallback');
