<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderLookupController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('storefront.home');

Route::get('/checkout/{package:slug}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:checkout')
    ->name('checkout.store');

Route::get('/order/{accessToken}', [OrderController::class, 'show'])->name('order.show');
Route::get('/order/{accessToken}/status', [OrderController::class, 'status'])
    ->middleware('throttle:order-status')
    ->name('order.status');
Route::get('/order/{accessToken}/download', [OrderController::class, 'download'])->name('order.download');

Route::get('/cek-pesanan', [OrderLookupController::class, 'show'])->name('order.lookup.show');
Route::post('/cek-pesanan', [OrderLookupController::class, 'search'])
    ->middleware('throttle:order-lookup')
    ->name('order.lookup.search');

Route::get('/syarat-ketentuan', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/kebijakan-privasi', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/kebijakan-refund', [LegalController::class, 'refund'])->name('legal.refund');
