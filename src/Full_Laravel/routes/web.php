<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dashboard\ChatController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\FarmController;
use App\Http\Controllers\QrSheetController;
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
        Route::get('/about', [SiteController::class, 'about'])->name('about');
        Route::get('/palms/{palm}', [SiteController::class, 'palm'])->name('palms.show');
        Route::post('/palms/{palm}/adopt', [SiteController::class, 'adopt'])
            ->middleware('throttle:10,1')->name('palms.adopt');
        Route::get('/adoptions/{adoption}', [SiteController::class, 'adoption'])->name('adoptions.show');
        Route::post('/harvest', [SiteController::class, 'harvest'])
            ->middleware('throttle:10,1')->name('harvest.store');

        Route::middleware('guest')->group(function () {
            Route::get('/login', [AuthController::class, 'show'])->name('login');
            Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1');
        });

        Route::middleware('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
            Route::get('/dashboard', DashboardController::class)->name('dashboard');
            Route::post('/dashboard/palms/{palm}/status', [FarmController::class, 'status'])->name('dashboard.palm-status');
            Route::post('/dashboard/adoptions/{adoption}/confirm', [FarmController::class, 'confirm'])->name('dashboard.confirm');
            Route::post('/dashboard/adoptions/{adoption}/cancel', [FarmController::class, 'cancel'])->name('dashboard.cancel');
            Route::get('/dashboard/chat/{farm}/{adopter}', [ChatController::class, 'index'])->name('dashboard.chat');
            Route::post('/dashboard/chat/{farm}/{adopter}', [ChatController::class, 'store'])
                ->middleware('throttle:30,1')->name('dashboard.chat.send');
        });
    });
