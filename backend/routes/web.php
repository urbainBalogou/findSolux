<?php

use App\Http\Controllers\Admin\BusinessController;
use App\Http\Controllers\Admin\BusinessProfileController;
use App\Http\Controllers\Admin\BusinessPromotionController;
use App\Http\Controllers\Admin\CommercialOfferController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PlatformSettingController;
use App\Http\Controllers\Admin\RequestAcceptancePriceController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\GaragePageController;
use App\Models\CommercialOffer;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/', function (): View {
    return view('welcome', [
        'offerGroups' => CommercialOffer::activeCatalog()->groupBy('type.value'),
        'downloadUrl' => config('findsolux.app_download_url'),
    ]);
});

// Page web publique d'un garage (R4), partagée depuis l'application.
Route::get('/garages/{business:slug}', GaragePageController::class)->name('garages.show');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/connexion', [SessionController::class, 'create'])->name('login');
        Route::post('/connexion', [SessionController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::delete('/session', [SessionController::class, 'destroy'])->name('logout');
        Route::resource('commercial-offers', CommercialOfferController::class)
            ->only(['index', 'store', 'update']);
        Route::put('/tarifs/acceptation', RequestAcceptancePriceController::class)->name('request-acceptance-price.update');
        Route::resource('business-promotions', BusinessPromotionController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::get('/garages', [BusinessController::class, 'index'])->name('businesses.index');
        Route::post('/garages/{business}/offres', [BusinessController::class, 'grant'])->name('businesses.grant');
        Route::middleware('can:manage-platform-records')->group(function () {
            Route::resource('garages', BusinessController::class)->parameters(['garages' => 'business'])
                ->names('businesses')->only(['create', 'store', 'edit', 'update', 'destroy']);
            Route::put('/garages/{business}/horaires', [BusinessProfileController::class, 'hours'])->name('businesses.hours');
            Route::put('/garages/{business}/services', [BusinessProfileController::class, 'services'])->name('businesses.services');
            Route::post('/garages/{business}/photos', [BusinessProfileController::class, 'storePhoto'])->name('businesses.photos.store');
            Route::patch('/garages/{business}/photos/{photo}', [BusinessProfileController::class, 'primaryPhoto'])->whereNumber('photo')->name('businesses.photos.primary');
            Route::delete('/garages/{business}/photos/{photo}', [BusinessProfileController::class, 'destroyPhoto'])->whereNumber('photo')->name('businesses.photos.destroy');

            Route::resource('utilisateurs', UserController::class)->parameters(['utilisateurs' => 'user'])
                ->names('users')->except('show');
            Route::patch('/utilisateurs/{user}/reactiver', [UserController::class, 'restore'])->name('users.restore');
            Route::resource('portefeuilles', WalletController::class)->parameters(['portefeuilles' => 'wallet'])
                ->names('wallets')->except(['create', 'show']);
            Route::post('/portefeuilles/{wallet}/ajustements', [WalletController::class, 'adjust'])->name('wallets.adjust');
        });
        Route::get('/parametres', [PlatformSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/parametres', [PlatformSettingController::class, 'update'])->name('settings.update');
    });
});
