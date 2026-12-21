<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('hata yanıtları site menüsü ve alt bilgisiyle Türkçe gösterilir', function (int $status) {
    config(['app.debug' => false]);
    Route::get('/test-error-page', fn () => abort($status, 'SECRET_EXCEPTION_DETAIL'));

    $this->get('/test-error-page')->assertStatus($status)
        ->assertSee('Ana sayfaya dön')
        ->assertSee('Ana menü')
        ->assertSee('Hızlı bağlantılar')
        ->assertSee('noindex, nofollow')
        ->assertDontSee('SECRET_EXCEPTION_DETAIL');
})->with([400, 401, 402, 403, 404, 405, 408, 409, 410, 413, 418, 419, 422, 429, 500, 501, 502, 503, 504]);

test('sunucu hatası görünümü veritabanı sorgusu olmadan oluşturulur', function () {
    DB::enableQueryLog();
    DB::flushQueryLog();
    $html = view('errors.500')->render();

    expect($html)->toContain('Beklenmeyen bir hata oluştu', 'Ana menü', 'Hızlı bağlantılar')
        ->and(DB::getQueryLog())->toBe([]);
});
