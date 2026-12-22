<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LicenseController as AdminLicenseController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\ReleaseController as AdminReleaseController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderLookupController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// Storefront Publik & Legal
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
Route::get('/order/{accessToken}/download/windows', [OrderController::class, 'downloadWindows'])->name('order.download.windows');
Route::get('/order/{accessToken}/guide', [OrderController::class, 'downloadGuide'])->name('order.guide');

Route::get('/cek-pesanan', [OrderLookupController::class, 'show'])->name('order.lookup.show');
Route::post('/cek-pesanan', [OrderLookupController::class, 'search'])
    ->middleware('throttle:order-lookup')
    ->name('order.lookup.search');

Route::get('/syarat-ketentuan', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/kebijakan-privasi', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/kebijakan-refund', [LegalController::class, 'refund'])->name('legal.refund');

// Panel Admin Terpadu (Single Domain /admin)
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
    });

    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Manajemen Lisensi
        Route::get('/licenses', [AdminLicenseController::class, 'index'])->name('licenses.index');
        Route::post('/licenses', [AdminLicenseController::class, 'store'])->name('licenses.store');
        Route::post('/licenses/{license}/reset-device', [AdminLicenseController::class, 'resetDevice'])->name('licenses.reset-device');
        Route::post('/licenses/{license}/extend', [AdminLicenseController::class, 'extend'])->name('licenses.extend');
        Route::post('/licenses/{license}/toggle-status', [AdminLicenseController::class, 'toggleStatus'])->name('licenses.toggle-status');

        // Manajemen Pesanan
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/sync-status', [AdminOrderController::class, 'syncStatus'])->name('orders.sync-status');
        Route::post('/orders/{order}/resend-email', [AdminOrderController::class, 'resendEmail'])->name('orders.resend-email');
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');

        // Manajemen Paket Harga
        Route::get('/packages', [AdminPackageController::class, 'index'])->name('packages.index');
        Route::get('/packages/create', [AdminPackageController::class, 'create'])->name('packages.create');
        Route::post('/packages', [AdminPackageController::class, 'store'])->name('packages.store');
        Route::get('/packages/{package}/edit', [AdminPackageController::class, 'edit'])->name('packages.edit');
        Route::put('/packages/{package}', [AdminPackageController::class, 'update'])->name('packages.update');
        Route::post('/packages/{package}/toggle-active', [AdminPackageController::class, 'toggleActive'])->name('packages.toggle-active');
        Route::delete('/packages/{package}', [AdminPackageController::class, 'destroy'])->name('packages.destroy');

        // Manajemen Rilis APK & Panduan PDF
        Route::get('/releases', [AdminReleaseController::class, 'index'])->name('releases.index');
        Route::post('/releases', [AdminReleaseController::class, 'store'])->name('releases.store');
        Route::post('/releases/guide', [AdminReleaseController::class, 'storeGuide'])->name('releases.guide.store');
        Route::delete('/releases/guide', [AdminReleaseController::class, 'destroyGuide'])->name('releases.guide.destroy');
        Route::post('/releases/{release}/set-latest', [AdminReleaseController::class, 'setLatest'])->name('releases.set-latest');
        Route::delete('/releases/{release}', [AdminReleaseController::class, 'destroy'])->name('releases.destroy');

        // Pengaturan Aplikasi Global (app_configs)
        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    });
});
