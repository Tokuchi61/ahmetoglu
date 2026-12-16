<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PublicPageController;
use App\Http\Middleware\HandlePublicSiteSettings;
use Illuminate\Support\Facades\Route;

Route::middleware(HandlePublicSiteSettings::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/urunler/{slug?}', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/urun/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
    Route::get('/iletisim', [ContactController::class, 'show'])->name('contact.show');
    Route::post('/iletisim', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
    Route::get('/sayfa/{slug}', PublicPageController::class)->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('pages.show');
});
