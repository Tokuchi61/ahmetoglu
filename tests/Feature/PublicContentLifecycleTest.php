<?php

use App\Models\Catalog;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(DatabaseMigrations::class);

test('dosyalar işlem tamamlanınca temizlenir ve ortak dosyalar korunur', function () {
    Storage::fake('local');
    $path = 'catalog-pdfs/shared.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4');
    $first = Catalog::factory()->create(['upload_path' => $path]);
    $second = Catalog::factory()->create(['upload_path' => $path]);
    $first->delete();
    Storage::disk('local')->assertExists($path);
    DB::beginTransaction();
    $second->delete();
    Storage::disk('local')->assertExists($path);
    DB::rollBack();
    Storage::disk('local')->assertExists($path);
    Catalog::findOrFail($second->id)->delete();
    Storage::disk('local')->assertMissing($path);

    $path = 'catalog-pdfs/replaced.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4');
    $catalog = Catalog::factory()->create(['upload_path' => $path]);
    $catalog->update(['upload_path' => 'catalog-pdfs/new.pdf']);
    Storage::disk('local')->assertMissing($path);

    Storage::fake('public');
    Storage::disk('public')->put('pdf/managed-by-folder.pdf', '%PDF-1.4');
    Catalog::factory()->create(['source' => 'folder', 'folder_path' => 'pdf/managed-by-folder.pdf'])->delete();
    Storage::disk('public')->assertExists('pdf/managed-by-folder.pdf');
});
