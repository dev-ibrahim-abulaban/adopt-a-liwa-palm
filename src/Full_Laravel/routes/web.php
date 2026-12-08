<?php

use App\Http\Controllers\SiteController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/en');

Route::prefix('{locale}')
    ->whereIn('locale', SetLocale::LOCALES)
    ->middleware(SetLocale::class)
    ->group(function () {
        Route::get('/', [SiteController::class, 'home'])->name('home');
        Route::get('/palms/{palm}', [SiteController::class, 'palm'])->name('palms.show');
        Route::post('/palms/{palm}/adopt', [SiteController::class, 'adopt'])
            ->middleware('throttle:10,1')->name('palms.adopt');
        Route::get('/adoptions/{adoption}', [SiteController::class, 'adoption'])->name('adoptions.show');
        Route::post('/harvest', [SiteController::class, 'harvest'])
            ->middleware('throttle:10,1')->name('harvest.store');
    });
