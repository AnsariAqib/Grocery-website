<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\DelhiveryWebhookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StoresController;
use App\Http\Controllers\TrackOrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - VIZORA FOODS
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
// There is no offers page any more. Hero slides, popups and old Google
// results still point here, so send them to the catalogue rather than a 404.
Route::permanentRedirect('/promotions', '/products');
Route::get('/b2b-categories', [CategoriesController::class, 'b2bIndex'])->name('b2b-categories');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::get('/track-order', [TrackOrderController::class, 'index'])->name('track-order');
Route::post('/track-order/lookup', [TrackOrderController::class, 'lookup'])
    ->middleware('throttle:20,1')
    ->name('track-order.lookup');
Route::get('/cart', fn () => \Inertia\Inertia::render('Cart'))->name('cart');
Route::get('/checkout', fn (\App\Services\RazorpayService $razorpay) => \Inertia\Inertia::render('Checkout', [
    'razorpayEnabled' => $razorpay->isEnabled(),
]))->name('checkout');
Route::get('/checkout/pincode-check', [\App\Http\Controllers\OrderController::class, 'checkPincode'])
    ->middleware('throttle:30,1')
    ->name('checkout.pincode-check');
Route::post('/checkout/quote', [\App\Http\Controllers\OrderController::class, 'quote'])
    ->middleware('throttle:60,1')
    ->name('checkout.quote');
Route::post('/checkout/coupon/apply', [CouponController::class, 'apply'])
    ->middleware('throttle:20,1')
    ->name('checkout.coupon.apply');
Route::post('/checkout/order', [\App\Http\Controllers\OrderController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('checkout.store');
Route::post('/checkout/payment/verify', [\App\Http\Controllers\PaymentController::class, 'verify'])
    ->middleware('throttle:10,1')
    ->name('checkout.payment.verify');
Route::post('/checkout/payment/failed', [\App\Http\Controllers\PaymentController::class, 'recordFailure'])
    ->middleware('throttle:10,1')
    ->name('checkout.payment.failed');
Route::get('/orders/{order}/invoice', [InvoiceController::class, 'downloadSigned'])
    ->middleware('signed')
    ->name('orders.invoice.signed');
Route::post('/webhooks/delhivery/{token}', [DelhiveryWebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('webhooks.delhivery');
Route::get('/privacy-policy', fn () => \Inertia\Inertia::render('PrivacyPolicy'))->name('privacy-policy');
Route::get('/terms-and-conditions', fn () => \Inertia\Inertia::render('TermsAndConditions'))->name('terms-and-conditions');
Route::get('/return-refund-policy', fn () => \Inertia\Inertia::render('ReturnRefundPolicy'))->name('return-refund-policy');
// Master catalogue PDFs (retail | b2b), uploaded from the admin panel.
Route::get('/catalogue/{type}/download', [CatalogueController::class, 'download'])->name('catalogue.download');
Route::post('/inquiry', [InquiryController::class, 'store'])
    ->middleware('throttle:6,1')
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
    Route::get('/account/orders/{order}/invoice', [InvoiceController::class, 'downloadForAccount'])
        ->middleware('throttle:30,1')
        ->name('account.orders.invoice');
    Route::post('/account/orders/{order}/sync', [AccountController::class, 'syncOrder'])
        ->middleware('throttle:20,1')
        ->name('account.orders.sync');
});
// Type-ahead for the header search box.
Route::get('/search/suggest', [SearchController::class, 'suggest'])
    ->middleware('throttle:60,1')
    ->name('search.suggest');

// Served by the app, not from public/, so both carry the live domain and the
// sitemap follows the catalogue.
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Legacy fallback: serve any remaining /storage/... or /uploads/... requests from public/assets.
Route::get('/storage/{path}', function (string $path) {
    if (str_contains($path, '..')) {
        abort(404);
    }

    foreach (['assets', 'uploads'] as $folder) {
        $base = realpath(public_path($folder));
        $full = $base !== false ? realpath($base.DIRECTORY_SEPARATOR.$path) : false;

        if ($base !== false && $full !== false && str_starts_with($full, $base.DIRECTORY_SEPARATOR) && is_file($full)) {
            return response()->file($full, [
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }
    }

    abort(404);
})->where('path', '.*')->name('storage.fallback');

Route::get('/uploads/{path}', function (string $path) {
    if (str_contains($path, '..')) {
        abort(404);
    }

    $base = realpath(public_path('assets'));
    $full = $base !== false ? realpath($base.DIRECTORY_SEPARATOR.$path) : false;

    if ($base !== false && $full !== false && str_starts_with($full, $base.DIRECTORY_SEPARATOR) && is_file($full)) {
        return response()->file($full, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    abort(404);
})->where('path', '.*')->name('uploads.fallback');
