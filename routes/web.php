<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'ready'])->group(function () {
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');

    Route::get('/portal', [DashboardController::class, 'portal'])->middleware('role:client,vendor')->name('portal');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');

        Route::get('/{role}s', [UserController::class, 'index'])->whereIn('role', ['client', 'vendor'])->name('users.index');
        Route::post('/{role}s', [UserController::class, 'store'])->whereIn('role', ['client', 'vendor'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/resend', [UserController::class, 'resend'])->name('users.resend');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

        Route::get('/entries/report', [EntryController::class, 'report'])->name('entries.report');
        Route::get('/entries/{entry}/pdf', [EntryController::class, 'pdf'])->name('entries.pdf');
        Route::resource('entries', EntryController::class)->except('show');
        Route::get('/entries/{entry}/receipt', [EntryController::class, 'receipt'])->name('entries.receipt');
        Route::patch('/entries/{entry}/rate', [EntryController::class, 'rate'])->name('entries.rate');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/users/{user}/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
    });
});
