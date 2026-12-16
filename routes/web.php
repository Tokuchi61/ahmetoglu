<?php

use App\Http\Controllers\HomeController;
use App\Http\Middleware\HandlePublicSiteSettings;
use Illuminate\Support\Facades\Route;

Route::middleware(HandlePublicSiteSettings::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
});
