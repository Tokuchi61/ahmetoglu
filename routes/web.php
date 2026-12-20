<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManualBackupDownloadController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductExportDownloadController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\HandlePublicSiteSettings;
use App\Http\Middleware\RecordVisit;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/sitemap-{part}.xml', [SeoController::class, 'sitemap'])->where('part', '[1-9][0-9]{0,4}')->name('seo.part');
Route::get('/admin/data-files/export/{file}', ProductExportDownloadController::class)
    ->where('file', '[a-z0-9_-]+\.(csv|xlsx|zip)')->name('admin.data-files.export');
Route::get('/admin/data-files/backup/{file}', ManualBackupDownloadController::class)
    ->where('file', '[a-z0-9_-]+\.zip')->name('admin.data-files.backup');

Route::middleware([HandlePublicSiteSettings::class, RecordVisit::class])->group(function (): void {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/urunler', [ProductController::class, 'index'])->name('product.index');
    Route::get('/urunler/{slug}', [CategoryController::class, 'show'])->name('category.show');
    Route::get('/urun/{slug}', [ProductController::class, 'show'])->name('product.show');
    Route::get('/kataloglar', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/kataloglar/{catalog}', [CatalogController::class, 'show'])->whereNumber('catalog')->middleware('throttle:catalog-view')->name('catalog.show');
    Route::get('/kataloglar/{catalog}/dosya/{mode}/{filename?}', [CatalogController::class, 'file'])->whereNumber('catalog')->whereIn('mode', ['view', 'full', 'print', 'download'])->where('filename', '[a-z0-9-]+\.pdf')->middleware('throttle:catalog-document')->name('catalog.file');
    Route::get('/referanslar', ReferenceController::class)->name('reference.index');
    Route::get('/iletisim', [ContactController::class, 'show'])->name('contact.show');
    Route::post('/iletisim', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
    Route::get('/sayfa/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('page.show');
});
