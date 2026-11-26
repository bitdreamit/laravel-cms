<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Platform\BillingController;
use App\Http\Controllers\Platform\DashboardController;
use App\Http\Controllers\Platform\PlanController;
use App\Http\Controllers\Platform\TenantController;
use Illuminate\Support\Facades\Route;

// Authentication routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Platform owner dashboard (central domain only)
Route::middleware(['auth'])->prefix('platform')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('platform.dashboard');

    Route::resource('tenants', TenantController::class)->names('platform.tenants');
    Route::post('/tenants/{id}/suspend', [TenantController::class, 'suspend'])->name('platform.tenants.suspend');
    Route::post('/tenants/{id}/reactivate', [TenantController::class, 'reactivate'])->name('platform.tenants.reactivate');

    Route::get('/billing', [BillingController::class, 'index'])->name('platform.billing.index');
    Route::post('/billing/invoices', [BillingController::class, 'createInvoice'])->name('platform.billing.invoices.store');
    Route::post('/billing/invoices/{id}/payments', [BillingController::class, 'recordPayment'])->name('platform.billing.payments.store');
    Route::get('/billing/revenue', [BillingController::class, 'revenue'])->name('platform.billing.revenue');

    Route::resource('plans', PlanController::class)->names('platform.plans');
});

// Admin redirect (if authenticated, go to dashboard, else go to login)
Route::get('/admin', function () {
    if (auth()->check()) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('login');
})->name('admin.index');
