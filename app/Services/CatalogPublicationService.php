<?php

namespace App\Services;

use App\Media\CatalogPathGenerator;
use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

final class CatalogPublicationService
{
    /** @return array<string, mixed> */
    public function build(string $destination): array
    {
        if (! app()->environment(['local', 'testing']) || ! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Yayın paketi yalnızca yerel MySQL/MariaDB ortamında hazırlanabilir.');
        }
        if (file_exists($destination) || is_link($destination)) {
            throw new RuntimeException('Her yayın için yeni bir çıktı klasörü seçin.');
        }
        File::ensureDirectoryExists(dirname($destination));
        $destination = realpath(dirname($destination)).DIRECTORY_SEPARATOR.basename($destination);
        foreach ([public_path(), storage_path('app/public')] as $public) {
            if (str_starts_with(strtolower(str_replace('\\', '/', $destination)).'/', strtolower(str_replace('\\', '/', realpath($public) ?: $public)).'/')) {
                throw new RuntimeException('Yayın paketi web üzerinden erişilen bir klasöre yazılamaz.');
            }
        }
        $staging = $destination.'.'.Str::uuid().'.tmp';
        File::ensureDirectoryExists($staging);
        try {
            $manifest = Cache::store(config('queue.catalog_lock_store'))->lock('catalog-data-integrity', 3600)->block(5, fn (): array => DB::transaction(function () use ($staging): array {
                app(BackupInventoryService::class)->lockCatalog();
                if (Storage::disk('local')->files('media-lifecycle') !== []) {
                    throw new RuntimeException('Önce tamamlanmamış medya işlemlerini catalog:media-reconcile ile çözün.');
                }

                return $this->writePackage($staging);
            }));
            if (! rename($staging, $destination)) {
                throw new RuntimeException('Doğrulanan yayın klasörü tamamlanamadı.');
            }

            return $manifest;
        } finally {
            if (is_dir($staging)) {
                File::deleteDirectory($staging);
            }
        }
    }

    /** @return array<string, mixed> */
    private function writePackage(string $directory): array
    {
        $products = Product::withTrashed()->orderBy('id')->get();
        $categories = Category::withTrashed()->orderBy('id')->get();
        if ($products->isEmpty() || $categories->isEmpty()) {
            throw new RuntimeException('Boş katalog için yayın paketi hazırlanamaz.');
        }
        $owners = [(new Product)->getMorphClass(), (new Category)->getMorphClass()];
        $manifest = ['version' => 1, 'created_at' => now()->toIso8601String(), 'products' => $products->count(), 'categories' => $categories->count(), 'media' => [], 'files' => []];
        $files = [];
        $sql = "-- Önce ayrı temizlik dosyasını çalıştırın.\nSET NAMES utf8mb4;\nSTART TRANSACTION;\n";
        foreach ($categories as $category) {
            $attributes = $category->getAttributes();
            $attributes['parent_id'] = null;
            $sql .= $this->insert('categories', $attributes);
        }
        foreach ($categories as $category) {
            if ($category->parent_id !== null) {
                $sql .= 'UPDATE `categories` SET `parent_id` = '.(int) $category->parent_id.' WHERE `id` = '.(int) $category->id.";\n";
            }
        }
        foreach ($products as $product) {
            if (! $categories->contains('id', $product->category_id)) {
                throw new RuntimeException('Ürünün kategorisi eksik: '.$product->uuid);
            }
            $attributes = $product->getAttributes();
            foreach (['created_by', 'updated_by', 'deleted_by'] as $column) {
                $attributes[$column] = null;
            }
            $sql .= $this->insert('products', $attributes);
        }
        foreach (CatalogMedia::query()->whereIn('model_type', $owners)->orderBy('id')->cursor() as $media) {
            $product = $media->model_type === $owners[0] ? $products->firstWhere('id', $media->model_id) : null;
            if (($media->model_type === $owners[0] && (! $product || $media->product_uuid !== $product->uuid))
                || ($media->model_type === $owners[1] && (! $categories->contains('id', $media->model_id) || $media->product_uuid !== null))) {
                throw new RuntimeException('Medyanın sahiplik ilişkisi geçersiz: '.$media->uuid);
            }
            $prefix = match ($media->disk) {
                'product_images' => 'images/product/',
                'category_images' => 'images/category/',
                'product_documents' => 'documents/product/',
                default => throw new RuntimeException('Medya diski desteklenmiyor: '.$media->disk),
            };
            if (($product && $media->disk === 'category_images') || (! $product && $media->disk !== 'category_images') || $media->conversions_disk !== $media->disk) {
                throw new RuntimeException('Medya diski ile sahibi uyuşmuyor: '.$media->uuid);
            }
            $disk = Storage::disk($media->disk);
            $relative = $media->getPathRelativeToRoot();
            $original = $disk->path($relative);
            if (! is_file($original) || ! $media->original_checksum || hash_file('sha256', $original) !== $media->original_checksum) {
                throw new RuntimeException('Asıl dosya eksik veya değişmiş: '.$media->uuid);
            }
            if (in_array($media->collection_name, ['gallery', 'cover'], true)) {
                foreach (['thumb', 'detail'] as $conversion) {
                    if (! $media->hasGeneratedConversion($conversion) || ! $disk->exists($media->getPathRelativeToRoot($conversion))) {
                        throw new RuntimeException('Yerel görsel dönüşümü eksik: '.$media->uuid.' / '.$conversion);
                    }
                }
                $this->addOptimizedFiles($media, $files);
            }
            $folder = (new CatalogPathGenerator)->getPath($media);
            foreach ($disk->allFiles($folder) as $path) {
                $this->addFile($media->disk, $path, $prefix.$path, $files);
            }
            $attributes = $media->getAttributes();
            unset($attributes['id']);
            $properties = $media->custom_properties;
            $properties[CatalogPathGenerator::DIRECTORY_PROPERTY] = rtrim($folder, '/');
            $attributes['custom_properties'] = json_encode($properties, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $sql .= $this->insert('media', $attributes);
            $manifest['media'][] = ['uuid' => $media->uuid, 'product_uuid' => $media->product_uuid, 'model_type' => $media->model_type, 'model_id' => $media->model_id, 'path' => $prefix.$relative, 'checksum' => $media->original_checksum];
        }
        $this->write($directory.'/01_KATALOG.sql', $sql."COMMIT;\n");
        $types = implode(', ', array_map(fn (string $type): string => "X'".bin2hex($type)."'", $owners));
        $this->write($directory.'/00_ESKI_KATALOG_VERILERINI_SIL.sql', "-- DİKKAT: Önce veritabanı yedeği alın. Ürün ve kategori verilerini siler.\nSET NAMES utf8mb4;\nSTART TRANSACTION;\nDELETE FROM `media` WHERE `model_type` IN ($types);\nDELETE FROM `slug_histories` WHERE `kind` IN ('product', 'category');\nDELETE FROM `view_counts` WHERE `visitable_type` IN ($types);\nDELETE FROM `products`;\nUPDATE `categories` SET `parent_id` = NULL;\nDELETE FROM `categories`;\nCOMMIT;\n");
        $archive = new ZipArchive;
        $zip = $directory.'/02_GORSELLER_VE_BELGELER.zip';
        if ($archive->open($zip, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Görsel ZIP dosyası oluşturulamadı.');
        }
        try {
            $archive->addEmptyDir('images/product');
            foreach ($files as $entry => $file) {
                if (! $archive->addFile($file['source'], $entry)) {
                    throw new RuntimeException('ZIP dosyası eklenemedi: '.$entry);
                }
                $manifest['files'][$entry] = $file['checksum'];
            }
        } finally {
            $closed = $archive->close();
        }
        if (! $closed || $archive->open($zip, ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('Görsel ZIP dosyası tamamlanamadı.');
        }
        try {
            foreach ($manifest['files'] as $entry => $checksum) {
                $stream = $archive->getStream($entry);
                if ($stream === false) {
                    throw new RuntimeException('ZIP girdisi okunamıyor: '.$entry);
                }
                try {
                    $hash = hash_init('sha256');
                    hash_update_stream($hash, $stream);
                    if (hash_final($hash) !== $checksum) {
                        throw new RuntimeException('ZIP dosya özeti uyuşmuyor: '.$entry);
                    }
                } finally {
                    fclose($stream);
                }
            }
        } finally {
            $archive->close();
        }
        $manifest['artifacts'] = [];
        foreach (['00_ESKI_KATALOG_VERILERINI_SIL.sql', '01_KATALOG.sql', '02_GORSELLER_VE_BELGELER.zip'] as $file) {
            $manifest['artifacts'][$file] = ['bytes' => filesize($directory.'/'.$file), 'sha256' => hash_file('sha256', $directory.'/'.$file)];
        }
        $this->write($directory.'/03_DOGRULAMA.json', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->write($directory.'/04_KURULUM.txt', File::get(base_path('docs/CATALOG_PUBLICATION.md')));

        return $manifest;
    }

    /** @param array<string, array{source: string, checksum: string}> $files */
    private function addOptimizedFiles(CatalogMedia $media, array &$files): void
    {
        $profiles = $media->collection_name === 'gallery' ? ['product-card', 'product-preview', 'product-gallery'] : ['product-card'];
        $base = rtrim(Storage::disk('public')->url(''), '/').'/';
        foreach ($profiles as $profile) {
            $image = app(ResponsiveImageService::class)->forMedia($media, $profile);
            if ($image['srcset'] === '') {
                throw new RuntimeException('Duyarlı görseller yerelde hazırlanamadı: '.$media->uuid);
            }
            foreach (explode(', ', $image['srcset']) as $source) {
                $url = explode(' ', $source)[0];
                $path = substr($url, strlen($base));
                if (! str_starts_with($url, $base) || ! preg_match('~^images/optimized/[a-f0-9]{64}-[0-9]+-v2\.webp$~D', $path)) {
                    throw new RuntimeException('Duyarlı görselin depolama yolu geçersiz.');
                }
                $this->addFile('public', $path, $path, $files);
                $manifest = preg_replace('~-[0-9]+-v2\.webp$~', '-v2.json', $path);
                $this->addFile('public', $manifest, $manifest, $files);
            }
        }
    }

    /** @param array<string, array{source: string, checksum: string}> $files */
    private function addFile(string $disk, string $path, string $entry, array &$files): void
    {
        $storage = Storage::disk($disk);
        $root = realpath($storage->path(''));
        $source = realpath($storage->path($path));
        if (! $root || ! $source || ! is_file($source) || str_contains($entry, '..') || strpbrk($entry, "\\:\0") !== false
            || ! str_starts_with(strtolower(str_replace('\\', '/', $source)), strtolower(rtrim(str_replace('\\', '/', $root), '/')).'/')) {
            throw new RuntimeException('Paket dosyasının yolu geçersiz: '.$entry);
        }
        $checksum = hash_file('sha256', $source);
        if (! $checksum || (isset($files[$entry]) && $files[$entry]['checksum'] !== $checksum)) {
            throw new RuntimeException('Paket dosyası çakışıyor: '.$entry);
        }
        $files[$entry] = ['source' => $source, 'checksum' => $checksum];
    }

    /** @param array<string, mixed> $attributes */
    private function insert(string $table, array $attributes): string
    {
        $columns = implode(', ', array_map(fn (string $column): string => '`'.$column.'`', array_keys($attributes)));

        return 'INSERT INTO `'.$table.'` ('.$columns.') VALUES ('.implode(', ', array_map($this->value(...), array_values($attributes))).");\n";
    }

    private function value(mixed $value): string
    {
        return $value === null ? 'NULL' : "CONVERT(X'".bin2hex((string) $value)."' USING utf8mb4)";
    }

    private function write(string $path, string $contents): void
    {
        if (File::put($path, $contents) !== strlen($contents)) {
            throw new RuntimeException('Paket dosyası eksik yazıldı: '.basename($path));
        }
    }
}
