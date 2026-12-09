<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dashboard\AdoptionsController;
use App\Http\Controllers\Dashboard\ChatController;
use App\Http\Controllers\Dashboard\ClaimController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\FarmController;
use App\Http\Controllers\Dashboard\FarmPalmController;
use App\Http\Controllers\Dashboard\FarmsController;
use App\Http\Controllers\Dashboard\HarvestController;
use App\Http\Controllers\Dashboard\PalmsController;
use App\Http\Controllers\Dashboard\PeopleController;
use App\Http\Controllers\Dashboard\PlansController;
use App\Http\Controllers\Dashboard\QrSheetController;
use App\Http\Controllers\Dashboard\ScanController;
use App\Http\Controllers\Dashboard\UpdatesController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/en');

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
            // Screens that add, change and remove data (the farm side, and keepers for updates).
            Route::prefix('/dashboard')->name('dashboard.')->group(function () {
                Route::get('/farms', [FarmsController::class, 'index'])->name('farms.index');
                Route::get('/farms/new', [FarmsController::class, 'create'])->name('farms.create');
                Route::post('/farms', [FarmsController::class, 'store'])->name('farms.store');
                Route::get('/farms/{farm}/edit', [FarmsController::class, 'edit'])->name('farms.edit');
                Route::put('/farms/{farm}', [FarmsController::class, 'update'])->name('farms.update');

                Route::get('/farm/palms/{palm}', FarmPalmController::class)->name('farm.palm');
                Route::post('/farm/palms/{palm}/adopt', [FarmPalmController::class, 'adopt'])->name('farm.adopt');
                Route::get('/farm/adopters', [FarmPalmController::class, 'adopters'])->middleware('throttle:60,1')->name('farm.adopters');
                Route::get('/palms', [PalmsController::class, 'index'])->name('palms.index');
                Route::get('/palms/new', [PalmsController::class, 'create'])->name('palms.create');
                Route::post('/palms', [PalmsController::class, 'store'])->name('palms.store');
                Route::get('/palms/{palm}/edit', [PalmsController::class, 'edit'])->name('palms.edit');
                Route::put('/palms/{palm}', [PalmsController::class, 'update'])->name('palms.update');
                Route::get('/qr-sheet', QrSheetController::class)->name('qr-sheet');

                Route::get('/plans', [PlansController::class, 'index'])->name('plans.index');
                Route::get('/plans/new', [PlansController::class, 'create'])->name('plans.create');
                Route::post('/plans', [PlansController::class, 'store'])->name('plans.store');
                Route::get('/plans/{plan}/edit', [PlansController::class, 'edit'])->name('plans.edit');
                Route::put('/plans/{plan}', [PlansController::class, 'update'])->name('plans.update');
                Route::post('/plans/{plan}/toggle', [PlansController::class, 'toggle'])->name('plans.toggle');

                Route::get('/adoptions', [AdoptionsController::class, 'index'])->name('adoptions.index');
                Route::get('/adoptions/{adoption}/edit', [AdoptionsController::class, 'edit'])->name('adoptions.edit');
                Route::put('/adoptions/{adoption}', [AdoptionsController::class, 'update'])->name('adoptions.update');
                Route::post('/adoptions/{adoption}/confirm', [AdoptionsController::class, 'confirm'])->name('confirm');
                Route::post('/adoptions/{adoption}/cancel', [AdoptionsController::class, 'cancel'])->name('cancel');

                Route::get('/updates', [UpdatesController::class, 'index'])->name('updates.index');
                Route::get('/updates/new', [UpdatesController::class, 'create'])->name('updates.create');
                Route::post('/updates', [UpdatesController::class, 'store'])->middleware('throttle:30,1')->name('updates.store');
                Route::get('/updates/{update}/edit', [UpdatesController::class, 'edit'])->name('updates.edit');
                Route::put('/updates/{update}', [UpdatesController::class, 'update'])->name('updates.update');
                Route::delete('/updates/{update}', [UpdatesController::class, 'destroy'])->name('updates.destroy');
                Route::get('/updates/{update}/send', [UpdatesController::class, 'send'])->name('updates.send');

                Route::get('/harvest', [HarvestController::class, 'index'])->name('harvest.index');
                Route::delete('/harvest/{signup}', [HarvestController::class, 'destroy'])->name('harvest.destroy');

                Route::get('/people', [PeopleController::class, 'index'])->name('people.index');
                Route::get('/people/new', [PeopleController::class, 'create'])->name('people.create');
                Route::post('/people', [PeopleController::class, 'store'])->name('people.store');
            });
            Route::get('/dashboard/{section?}', DashboardController::class)->where('section', DashboardController::SECTIONS)->name('dashboard');
            Route::post('/dashboard/claim', [ClaimController::class, 'store'])->middleware('throttle:10,1')->name('dashboard.claim');
            Route::get('/dashboard/farm-requests/{farmRequest}/proof', [ClaimController::class, 'proof'])->name('dashboard.requests.proof');
            Route::post('/dashboard/palms/{palm}/status', [FarmController::class, 'status'])->name('dashboard.palm-status');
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
