<?php

use App\Http\Controllers\FaqController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\FeedbackController;
use App\Http\Controllers\Shop\PaystackWebhookController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\WrappedController;
use App\Http\Controllers\ThankYouController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/admin/{path?}', function (): RedirectResponse {
    return redirect()->route('home');
})->where('path', '.*');
Route::get('/faqs', FaqController::class)->name('faqs');
Route::get('/thank-you', ThankYouController::class)->name('thank-you');
Route::get('/privacy', PrivacyController::class)->name('privacy');

Route::get('/wrapped/{token}', [WrappedController::class, 'show'])
    ->where('token', '[a-z0-9]+')
    ->name('wrapped.show');

Route::get('/shop', [ProductController::class, 'index'])->name('shop.index');
Route::get('/shop/{product}', [ProductController::class, 'show'])->name('shop.show');

Route::redirect('/formulas/{formula}', '/shop/{formula}', 301)->name('formulas.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::middleware('throttle:shop-cart')->group(function (): void {
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
    Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
});

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:shop-checkout')
    ->name('checkout.store');
Route::post('/checkout/loyalty-preview', [CheckoutController::class, 'previewLoyalty'])
    ->middleware('throttle:shop-loyalty')
    ->name('checkout.loyalty.preview');
Route::middleware('throttle:shop-promo')->group(function (): void {
    Route::post('/checkout/promo', [CheckoutController::class, 'applyPromo'])->name('checkout.promo.apply');
    Route::delete('/checkout/promo', [CheckoutController::class, 'removePromo'])->name('checkout.promo.remove');
});
Route::middleware('throttle:shop-points')->group(function (): void {
    Route::post('/checkout/points', [CheckoutController::class, 'applyPoints'])->name('checkout.points.apply');
    Route::delete('/checkout/points', [CheckoutController::class, 'removePoints'])->name('checkout.points.remove');
});
Route::get('/checkout/{order}/pay', [CheckoutController::class, 'payment'])->name('checkout.payment');
Route::post('/checkout/{order}/pay/start', [CheckoutController::class, 'startPayment'])
    ->middleware('throttle:shop-payment')
    ->name('checkout.payment.start');
Route::post('/checkout/{order}/pay', [CheckoutController::class, 'storePaymentProof'])
    ->middleware('throttle:shop-payment')
    ->name('checkout.payment.store');
Route::get('/checkout/paystack/callback', [CheckoutController::class, 'paystackCallback'])
    ->name('checkout.paystack.callback');
Route::get('/checkout/confirmation/{order}/receipt', [CheckoutController::class, 'receipt'])->name('checkout.receipt');
Route::get('/checkout/confirmation/{order}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

Route::post('/webhooks/paystack', PaystackWebhookController::class)
    ->middleware('throttle:shop-payment')
    ->name('webhooks.paystack');

Route::get('/feedback/{token}', [FeedbackController::class, 'show'])
    ->where('token', '[a-z0-9]+')
    ->name('feedback.show');
Route::post('/feedback/{token}', [FeedbackController::class, 'store'])
    ->middleware('throttle:shop-feedback')
    ->where('token', '[a-z0-9]+')
    ->name('feedback.store');
