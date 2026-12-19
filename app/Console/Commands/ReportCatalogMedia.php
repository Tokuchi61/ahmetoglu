<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('catalog:media-report')]
#[Description('Ürün ve kategori görsellerindeki eksik dosyaları ve kayıtsız medya klasörlerini silmeden raporlar.')]
final class ReportCatalogMedia extends Command
{
    public function handle(): int
    {
        $issues = 0;
        foreach (['product_images', 'category_images'] as $disk) {
            $storage = Storage::disk($disk);
            $known = [];
            foreach (DB::table('media')->where('disk', $disk)->select('id', 'model_id', 'file_name')->lazyById(500) as $row) {
                $directory = $row->model_id.'/'.$row->id;
                $known[$directory] = true;
                if (basename(str_replace('\\', '/', $row->file_name)) !== $row->file_name || ! $storage->exists($directory.'/'.$row->file_name)) {
                    $issues++;
                    $this->warn("Eksik asıl dosya · $disk/$directory");
                }
            }
            foreach ($storage->directories() as $owner) {
                if (! ctype_digit($owner)) {
                    continue;
                }
                foreach ($storage->directories($owner) as $directory) {
                    if (ctype_digit(basename($directory)) && ! isset($known[$directory])) {
                        $issues++;
                        $this->warn("Kayıtsız medya klasörü · $disk/$directory");
                    }
                }
            }
        }
        $this->info("Bulgu sayısı · $issues. Hiçbir dosya değiştirilmedi.");

        return self::SUCCESS;
    }
}
