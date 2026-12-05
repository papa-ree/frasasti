<?php

use Bale\Frasasti\Livewire\Pages\Guest\Aduan\Index as AduanIndex;
use Bale\Frasasti\Livewire\Pages\Guest\Aduan\Tracking as AduanTracking;
use Bale\Frasasti\Livewire\Pages\Landlord\AduanMasuk\Form as AduanMasukForm;
use Bale\Frasasti\Livewire\Pages\Landlord\AduanMasuk\Index as AduanMasukIndex;
use Bale\Frasasti\Livewire\Pages\Landlord\Notification\Index as NotificationIndex;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function () {

    // Public: Aduan / Bantuan (tanpa login)
    Route::get('bantuan', AduanIndex::class)
        ->middleware('throttle:30,1')
        ->name('frasasti.aduan.index');

    Route::get('frasasti/aduan/{ref_code}', AduanTracking::class)
        ->middleware('throttle:30,1')
        ->name('frasasti.aduan.tracking');

    // Landlord: pengelolaan aduan masuk
    Route::middleware(['auth'])->prefix('frasasti')->group(function () {

        Route::group(['middleware' => ['permission:aduan.read']], function () {
            Route::get('aduan-masuk', AduanMasukIndex::class)->name('frasasti.aduan-masuk.index');
        });

        Route::group(['middleware' => ['permission:aduan.update']], function () {
            Route::get('aduan-masuk/{aduan}/edit', AduanMasukForm::class)->name('frasasti.aduan-masuk.edit');
        });

        Route::group(['middleware' => ['permission:frasasti.notification.read']], function () {
            Route::get('notifications', NotificationIndex::class)->name('frasasti.notification.index');
        });

    });
});
