<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dashboard\ChatController;
use App\Http\Controllers\Dashboard\ClaimController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\FarmController;
use App\Http\Controllers\Dashboard\ScanController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\QrSheetController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/en');

Route::get('/admin/qr-sheet', QrSheetController::class)->middleware('auth')->name('admin.qr-sheet');

Route::prefix('{locale}')
    ->whereIn('locale', SetLocale::LOCALES)
    ->middleware(SetLocale::class)
    ->group(function () {
        Route::get('/', [SiteController::class, 'home'])->name('home');
        Route::get('/map/palms', [MapController::class, 'palms'])->middleware('throttle:120,1')->name('map.palms');
        Route::get('/about', [SiteController::class, 'about'])->name('about');
        Route::get('/palms/{palm}', [SiteController::class, 'palm'])->name('palms.show');
        Route::get('/adoptions/{adoption}', [SiteController::class, 'adoption'])->name('adoptions.show');
        Route::post('/harvest', [SiteController::class, 'harvest'])
            ->middleware('throttle:10,1')->name('harvest.store');

        Route::middleware('guest')->group(function () {
            Route::get('/login', [AuthController::class, 'show'])->name('login');
            Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1');
            Route::get('/register', [RegisterController::class, 'show'])->name('register');
            Route::post('/register/adopter', [RegisterController::class, 'adopter'])->middleware('throttle:6,1')->name('register.adopter');
            Route::post('/register/owner', [RegisterController::class, 'owner'])->middleware('throttle:6,1')->name('register.owner');
        });

        Route::middleware('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
            // Adopting needs an adopter account, so every palm has one known family.
            Route::post('/palms/{palm}/adopt', [SiteController::class, 'adopt'])
                ->middleware('throttle:10,1')->name('palms.adopt');
            Route::get('/dashboard/{section?}', DashboardController::class)->where('section', DashboardController::SECTIONS)->name('dashboard');
            Route::post('/dashboard/claim', [ClaimController::class, 'store'])->middleware('throttle:10,1')->name('dashboard.claim');
            Route::get('/dashboard/farm-requests/{farmRequest}/proof', [ClaimController::class, 'proof'])->name('dashboard.requests.proof');
            Route::post('/dashboard/palms/{palm}/status', [FarmController::class, 'status'])->name('dashboard.palm-status');
            Route::post('/dashboard/adoptions/{adoption}/confirm', [FarmController::class, 'confirm'])->name('dashboard.confirm');
            Route::post('/dashboard/adoptions/{adoption}/cancel', [FarmController::class, 'cancel'])->name('dashboard.cancel');
            Route::post('/dashboard/farm-requests/{farmRequest}/approve', [ScanController::class, 'approve'])->name('dashboard.requests.approve');
            Route::post('/dashboard/farm-requests/{farmRequest}/reject', [ScanController::class, 'reject'])->name('dashboard.requests.reject');
            Route::post('/dashboard/farms/{farm}/scan', [ScanController::class, 'scan'])->middleware('throttle:6,1')->name('dashboard.scan');
            Route::get('/dashboard/farms/{farm}/scan.png', [ScanController::class, 'preview'])->name('dashboard.scan.preview');
            Route::get('/dashboard/messages', [ChatController::class, 'page'])->name('dashboard.messages');
            Route::get('/dashboard/chat/{farm}/{adopter}', [ChatController::class, 'index'])->name('dashboard.chat');
            Route::post('/dashboard/chat/{farm}/{adopter}', [ChatController::class, 'store'])
                ->middleware('throttle:30,1')->name('dashboard.chat.send');
        });
    });
