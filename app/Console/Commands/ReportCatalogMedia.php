<?php

namespace App\Console\Commands;

use App\Models\CatalogMedia;
use App\Models\Product;
use App\Services\CatalogIdentityService;
use App\Services\ManagedFileService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

#[Signature('catalog:media-report')]
#[Description('Ürün ve kategori görsellerindeki eksik dosyaları ve kayıtsız medya klasörlerini silmeden raporlar.')]
final class ReportCatalogMedia extends Command
{
    public function handle(): int
    {
        $issues = 0;
        $identity = app(CatalogIdentityService::class);
        foreach (CatalogMedia::query()->lazyById(200) as $media) {
            if (in_array($media->disk, ['product_images', 'category_images'], true)
                && ! Storage::disk($media->disk)->exists($media->getPathRelativeToRoot())) {
                continue;
            }
            try {
                if ($media->product_uuid) {
                    $owner = Product::withTrashed()->find($media->model_id);
                    if (! $owner) {
                        throw ValidationException::withMessages(['media' => 'Ürün kaydı bulunamadı.']);
                    }
                    $identity->reference($owner, $media);
                } elseif (! $media->original_checksum || $identity->checksum($media->disk, $media->getPathRelativeToRoot()) !== $media->original_checksum) {
                    throw ValidationException::withMessages(['media' => 'Dosya özeti uyuşmuyor veya ilk kayıt eksik.']);
                }
            } catch (ValidationException $exception) {
                $issues++;
                $this->warn("Medya {$media->uuid} · ".$exception->validator->errors()->first());
            }
        }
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
        $files = app(ManagedFileService::class);
        foreach (['local' => ['catalog-pdfs'], 'public' => ['catalog-covers', 'reference-logos', 'site-branding', 'seo']] as $disk => $folders) {
            foreach ($folders as $folder) {
                foreach (Storage::disk($disk)->allFiles($folder) as $path) {
                    if (! $files->isReferenced($disk, $path)) {
                        $issues++;
                        $this->warn("Kullanılmayan içerik dosyası · $disk/$path");
                    }
                }
            }
        }
        $this->info("Bulgu sayısı · $issues. Hiçbir dosya değiştirilmedi.");

        return self::SUCCESS;
    }
}
