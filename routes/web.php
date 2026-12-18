<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\HandlePublicSiteSettings;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/sitemap-{part}.xml', [SeoController::class, 'sitemap'])->where('part', '[1-9][0-9]{0,4}')->name('seo.part');

Route::middleware(HandlePublicSiteSettings::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/urunler', [ProductController::class, 'index'])->name('product.index');
    Route::get('/urunler/{slug}', [CategoryController::class, 'show'])->name('category.show');
    Route::get('/urun/{slug}', [ProductController::class, 'show'])->name('product.show');
    Route::get('/iletisim', [ContactController::class, 'show'])->name('contact.show');
    Route::post('/iletisim', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
    Route::get('/sayfa/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('page.show');
});
