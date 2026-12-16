<?php

use App\Http\Middleware\HandlePublicSiteSettings;
use Illuminate\Support\Facades\Route;

Route::middleware(HandlePublicSiteSettings::class)->group(function (): void {
    Route::get('/', fn () => view('welcome'))->name('home');
});
