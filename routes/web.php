<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\TransliterateController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware([SetLocaleMiddleware::class])->group(function () {
    Route::get('/', function () {
        return auth()->check()
            ? (auth()->user()->isAdmin() ? redirect()->route('admin.dashboard') : redirect()->route('dashboard'))
            : view('welcome');
    })->name('home');

    Route::get('/track', [ComplaintController::class, 'track'])->name('complaints.track');
    Route::post('/toggle-theme', [AuthController::class, 'toggleTheme'])->name('theme.toggle');
    Route::post('/toggle-locale', [AuthController::class, 'toggleLocale'])->name('locale.toggle');
    Route::get('/marathi-transliterate', [TransliterateController::class, 'transliterate'])->name('marathi.transliterate');

    Route::middleware('guest')->group(function () {
        Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->name('register.post');
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware('auth')->group(function () {
        Route::get('/dashboard', [ComplaintController::class, 'dashboard'])->name('dashboard');
        Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
        Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
        Route::get('/complaints/{id}', [ComplaintController::class, 'show'])->name('complaints.show');
        Route::get('/complaints/{id}/receipt', [ComplaintController::class, 'downloadReceipt'])->name('complaints.receipt');
        Route::get('/complaints/{id}/edit', [ComplaintController::class, 'edit'])->name('complaints.edit');
        Route::put('/complaints/{id}', [ComplaintController::class, 'update'])->name('complaints.update');
        Route::delete('/complaints/{id}', [ComplaintController::class, 'destroy'])->name('complaints.destroy');
        Route::post('/ai/classify', [AiController::class, 'classify'])->name('ai.classify');
    });

    Route::middleware(['auth', AdminMiddleware::class])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/notifications/read', [AdminController::class, 'markNotificationsRead'])->name('notifications.read');
        Route::put('/complaints/{id}/status', [AdminController::class, 'updateStatus'])->name('complaints.status');
        Route::get('/categories', [AdminController::class, 'categories'])->name('categories');
        Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::delete('/categories/{id}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');
        Route::get('/officers', [AdminController::class, 'officers'])->name('officers');
        Route::post('/officers', [AdminController::class, 'storeOfficer'])->name('officers.store');
        Route::delete('/officers/{id}', [AdminController::class, 'destroyOfficer'])->name('officers.destroy');
    });
});
