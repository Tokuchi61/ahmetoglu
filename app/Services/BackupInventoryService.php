<?php

namespace App\Services;

use App\Models\CatalogMedia;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class BackupInventoryService
{
    public const MANIFEST = 'backup-manifest.json';

    private const TABLE_KEYS = [
        'products' => ['id'], 'media' => ['id'], 'categories' => ['id'],
        'category_product' => ['category_id', 'product_id'],
        'product_attributes' => ['id'], 'related_products' => ['product_id', 'related_product_id'],
    ];

    public function lockCatalog(): void
    {
        foreach (self::TABLE_KEYS as $table => $columns) {
            DB::table($table)->forceIndex('PRIMARY')->select($columns)->sharedLock()->get();
        }
    }

    public function catalogFingerprint(): string
    {
        $hash = hash_init('sha256');
        foreach (self::TABLE_KEYS as $table => $columns) {
            hash_update($hash, $table."\n");
            $query = DB::table($table);
            foreach ($columns as $column) {
                $query->orderBy($column);
            }
            foreach ($query->cursor() as $row) {
                hash_update($hash, json_encode($row, JSON_THROW_ON_ERROR)."\n");
            }
        }

        return hash_final($hash);
    }

    /**
     * @param  list<string>  $scopes
     * @param  list<string>  $files
     * @return array<string, mixed>
     */
    public function capture(array $scopes, array $files): array
    {
        $inventory = [
            'version' => 1,
            'backup_uuid' => (string) Str::uuid(),
            'created_at' => now()->toIso8601String(),
            'scopes' => $scopes,
            'catalog_fingerprint' => $this->catalogFingerprint(),
            'products' => [],
            'media' => [],
            'files' => [],
        ];
        foreach (Product::withTrashed()->lazyById(200) as $product) {
            $inventory['products'][] = [
                'id' => $product->id, 'uuid' => $product->uuid, 'product_code' => $product->product_code,
                'attributes' => Arr::only($product->getAttributes(), $product->getFillable()),
            ];
        }
        $identity = app(CatalogIdentityService::class);
        foreach (CatalogMedia::query()->lazyById(200) as $media) {
            if ($media->model_type === (new Product)->getMorphClass() && ! $media->product_uuid) {
                throw new RuntimeException('Ürün medyasında kalıcı sahiplik kimliği eksik.');
            }
            if ($media->product_uuid) {
                $owner = Product::withTrashed()->find($media->model_id);
                if (! $owner || $owner->uuid !== $media->product_uuid) {
                    throw new RuntimeException('Medyanın ürün UUID ilişkisi geçersiz.');
                }
            }
            $checksum = $identity->checksum($media->disk, $media->getPathRelativeToRoot());
            if (! $media->original_checksum || $checksum !== $media->original_checksum) {
                throw new RuntimeException('Medya bütünlük özeti eksik veya dosya değişmiş. catalog:identity-backfill sonucunu inceleyin.');
            }
            $inventory['media'][] = [
                'uuid' => $media->uuid,
                'product_uuid' => $media->product_uuid,
                'model_id' => $media->model_id,
                'model_type' => $media->model_type,
                'collection' => $media->collection_name,
                'disk' => $media->disk,
                'path' => $media->getPathRelativeToRoot(),
                'checksum' => $checksum,
                'name' => $media->name,
                'order' => $media->order_column,
                'custom_properties' => $media->custom_properties,
                'archive_path' => $this->archivePath(Storage::disk($media->disk)->path($media->getPathRelativeToRoot())),
            ];
        }
        foreach ($files as $file) {
            $path = $this->archivePath($file);
            $checksum = hash_file('sha256', $file);
            if (! $checksum) {
                throw new RuntimeException('Yedeklenecek dosya okunamadı.');
            }
            $inventory['files'][$path] = $checksum;
        }

        return $inventory;
    }

    public function archivePath(string $file): string
    {
        $resolved = realpath($file);
        foreach ([
            'product_images' => 'public/images/product/',
            'category_images' => 'public/images/category/',
            'product_documents' => 'public/documents/product/',
            'public' => 'public/',
            'local' => 'private/',
        ] as $disk => $prefix) {
            $root = realpath(Storage::disk($disk)->path(''));
            if ($root !== false && $resolved !== false && str_starts_with($resolved, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
                return $prefix.str_replace('\\', '/', substr($resolved, strlen(rtrim($root, DIRECTORY_SEPARATOR)) + 1));
            }
        }

        throw new RuntimeException('Yedek dosyası izin verilen depolama klasörlerinin dışında.');
    }

    /** @return array<string, mixed> */
    public function verifyArchive(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Yedek ZIP dosyası açılamadı.');
        }

        try {
            $json = $zip->getFromName(self::MANIFEST);
            if ($json === false) {
                throw new RuntimeException('Yedek envanteri bulunamadı.');
            }
            $manifest = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            if (($manifest['version'] ?? null) !== 1 || ! Str::isUuid($manifest['backup_uuid'] ?? '')) {
                throw new RuntimeException('Yedek envanterinin biçimi geçersiz.');
            }
            foreach ($manifest['files'] as $entry => $checksum) {
                $stream = $zip->getStream($entry);
                if ($stream === false) {
                    throw new RuntimeException("Yedekte eksik dosya · {$entry}");
                }
                try {
                    $hash = hash_init('sha256');
                    hash_update_stream($hash, $stream);
                    if (hash_final($hash) !== $checksum) {
                        throw new RuntimeException("Yedek dosya özeti uyuşmuyor · {$entry}");
                    }
                } finally {
                    fclose($stream);
                }
            }
            $owners = array_column($manifest['products'], null, 'uuid');
            if (count($owners) !== count($manifest['products'])
                || count(array_unique(array_column($manifest['media'], 'uuid'))) !== count($manifest['media'])) {
                throw new RuntimeException('Yedekte yinelenen kalıcı kimlikler var.');
            }
            foreach ($manifest['media'] as $media) {
                if ($media['product_uuid'] && (! isset($owners[$media['product_uuid']])
                    || (int) $owners[$media['product_uuid']]['id'] !== (int) $media['model_id'])) {
                    throw new RuntimeException('Yedekte ürün ve medya sahipliği uyuşmuyor.');
                }
                $isImage = str_starts_with($media['archive_path'], 'public/images/')
                    || preg_match('/\.(avif|bmp|gif|heic|ico|jpe?g|png|svg|tiff?|webp)$/i', $media['path']) === 1;
                $included = in_array($isImage ? 'images' : 'files', $manifest['scopes'], true);
                if ($included && ($manifest['files'][$media['archive_path']] ?? null) !== $media['checksum']) {
                    throw new RuntimeException('Yedekte medya dosyası ile UUID envanteri uyuşmuyor.');
                }
            }

            return $manifest;
        } finally {
            $zip->close();
        }
    }

    /** @param array<string, mixed> $manifest */
    public function verifyRestoredCatalog(array $manifest): void
    {
        if (Product::withTrashed()->count() !== count($manifest['products'])
            || CatalogMedia::query()->count() !== count($manifest['media'])) {
            throw new RuntimeException('Geri yüklenen katalog kayıt sayıları yedekle uyuşmuyor.');
        }
        $identity = app(CatalogIdentityService::class);
        foreach ($manifest['products'] as $entry) {
            $product = Product::withTrashed()->where('uuid', $entry['uuid'])->first();
            if (! $product || $product->product_code !== $entry['product_code']) {
                throw new RuntimeException('Geri yüklenen ürün kimliği veya kodu uyuşmuyor.');
            }
            if (isset($entry['attributes']) && Arr::only($product->getAttributes(), $product->getFillable()) != $entry['attributes']) {
                throw new RuntimeException('Geri yüklenen ürün alanları veya SEO verileri yedekle uyuşmuyor.');
            }
        }
        foreach ($manifest['media'] as $entry) {
            $media = CatalogMedia::query()->where('uuid', $entry['uuid'])->first();
            if (! $media || $media->product_uuid !== $entry['product_uuid']
                || $media->collection_name !== $entry['collection'] || $media->disk !== $entry['disk']
                || $media->original_checksum !== $entry['checksum']) {
                throw new RuntimeException('Geri yüklenen medya kimliği veya sahipliği uyuşmuyor.');
            }
            if (array_key_exists('custom_properties', $entry)
                && ($media->custom_properties != $entry['custom_properties'] || $media->name !== $entry['name']
                    || $media->order_column != $entry['order'])) {
                throw new RuntimeException('Geri yüklenen medya alt metinleri, adı veya sırası uyuşmuyor.');
            }
            if ($entry['product_uuid']) {
                $owner = Product::withTrashed()->where('uuid', $entry['product_uuid'])->firstOrFail();
                $identity->reference($owner, $media);
            } elseif ($identity->checksum($media->disk, $media->getPathRelativeToRoot()) !== $entry['checksum']) {
                throw new RuntimeException('Geri yüklenen medya dosya özeti uyuşmuyor.');
            }
        }
    }
}
