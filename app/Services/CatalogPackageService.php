<?php

namespace App\Services;

use App\Media\CatalogPathGenerator;
use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Services\Seo\CrawlCacheService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\LaravelSettings\Support\SettingsCacheFactory;
use ZipArchive;

final class CatalogPackageService
{
    public const SCOPES = ['categories' => 'Kategoriler', 'products' => 'Ürünler', 'media' => 'Medya ve belgeler', 'settings' => 'Site ayarları'];

    public const TABLE_SCOPES = ['categories' => 'Kategoriler', 'products' => 'Ürünler', 'media' => 'Medya kayıtları (görseller)', 'settings' => 'Site ayarları'];

    private const MANIFEST = 'catalog-package.json';

    private const SETTINGS_GROUPS = ['general', 'branding', 'contact', 'social_media', 'seo', 'product'];

    private const MEDIA_FIELDS = [
        'uuid', 'collection_name', 'name', 'file_name', 'mime_type', 'disk', 'conversions_disk',
        'size', 'manipulations', 'custom_properties', 'generated_conversions', 'responsive_images',
        'order_column', 'original_checksum',
    ];

    public function __construct(private CatalogIdentityService $identity, private BackupInventoryService $inventory) {}

    /** @return array{categories: int, products: int, media: int, settings: int} */
    public function export(string $path, array $scopes = []): array
    {
        $scopes = $this->scopes($scopes);

        return $this->locked(function () use ($path, $scopes): array {
            if (file_exists($path)) {
                throw new RuntimeException('Bu adla bir ZIP zaten var.');
            }

            $temporary = $path.'.'.Str::uuid().'.tmp';
            $zip = new ZipArchive;
            if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException('Katalog ZIP dosyası oluşturulamadı.');
            }

            try {
                $manifest = DB::transaction(function () use ($zip, $scopes): array {
                    $this->inventory->lockCatalog();
                    $manifest = $this->snapshot($zip, $scopes);
                    if (! $zip->addFromString(self::MANIFEST, json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) || ! $zip->close()) {
                        throw new RuntimeException('Katalog ZIP dosyası yazılamadı.');
                    }

                    return $manifest;
                });

                $check = $this->open($temporary);
                try {
                    $this->verifyFiles($check, $manifest['files']);
                } finally {
                    $check->close();
                }
                if (! rename($temporary, $path)) {
                    throw new RuntimeException('Katalog ZIP dosyası yayımlanamadı.');
                }

                return $this->counts($manifest);
            } finally {
                if (is_file($temporary)) {
                    File::delete($temporary);
                }
            }
        });
    }

    /** @return array{categories: int, products: int, media: int, settings: int} */
    public function import(string $path, array $scopes = []): array
    {
        $zip = $this->open($path);
        try {
            $entry = $zip->statName(self::MANIFEST);
            if (! $entry || $entry['size'] > 32 * 1024 * 1024) {
                throw new RuntimeException('Katalog paketinin envanteri bulunamadı veya çok büyük.');
            }
            $manifest = json_decode($zip->getFromName(self::MANIFEST), true, 512, JSON_THROW_ON_ERROR);
            $this->validateManifest($manifest);
            $this->verifyFiles($zip, $manifest['files']);
            $available = $manifest['scopes'] ?? array_keys(self::SCOPES);
            $selected = array_intersect($this->scopes($scopes), $available);
            if ($selected === []) {
                throw new RuntimeException('Seçilen bölümler bu katalog paketinde bulunmuyor.');
            }
            foreach (array_diff(array_keys(self::SCOPES), $selected) as $scope) {
                $manifest[$scope] = [];
            }
            if (! in_array('settings', $selected, true)) {
                $manifest['settings_files'] = [];
            }

            return $this->apply($manifest, $zip);
        } finally {
            $zip->close();
        }
    }

    public function exportTables(array $scopes): array
    {
        return $this->locked(fn (): array => DB::transaction(function () use ($scopes): array {
            $this->inventory->lockCatalog();

            return $this->snapshot(null, $this->scopes($scopes));
        }));
    }

    public function importTables(array $manifest): array
    {
        $this->validateManifest($manifest, tables: true);

        return $this->apply($manifest, null);
    }

    private function apply(array $manifest, ?ZipArchive $zip): array
    {
        return $this->locked(function () use ($zip, $manifest): array {
            $created = [];
            DB::transaction(function () use ($zip, $manifest, &$created): void {
                DB::connection()->afterRollBack(function () use (&$created): void {
                    foreach (array_reverse($created) as [$disk, $path]) {
                        Storage::disk($disk)->delete($path);
                    }
                });

                $categories = $this->saveCategories($manifest['categories']);
                $products = $this->saveProducts($manifest['products'], $categories);
                foreach ($manifest['media'] as $uuid => $record) {
                    $owner = $record['owner_type'] === 'product'
                        ? ($products[$record['owner']] ?? Product::query()->where('uuid', $record['owner'])->lockForUpdate()->first())
                        : ($categories[$record['owner']] ?? Category::query()->where('slug', $record['owner'])->lockForUpdate()->first());
                    if (! $owner) {
                        throw new RuntimeException('Paket medyasının sahibi bulunamadı · '.$uuid);
                    }
                    $this->saveMedia($zip, $manifest['files'], $uuid, $record, $owner, $created);
                }

                foreach ($manifest['settings'] as $setting) {
                    DB::table('settings')->where('group', $setting['group'])->where('name', $setting['name'])
                        ->update(['payload' => $setting['payload'], 'updated_at' => now()]);
                }
                foreach ($manifest['settings_files'] as $file) {
                    $entry = 'settings/'.$file;
                    $this->copyFile($zip, 'public', $file, $entry, $manifest['files'][$entry], $created);
                }

                app(ProductTotalCache::class)->invalidate();
                app(CrawlCacheService::class)->invalidate();
                if ($manifest['settings'] !== []) {
                    DB::afterCommit(function (): void {
                        foreach (app(SettingsCacheFactory::class)->all() as $cache) {
                            $cache->clear();
                        }
                    });
                }
            });

            return $this->counts($manifest);
        });
    }

    public function scopes(array $scopes): array
    {
        if ($scopes === []) {
            return array_keys(self::SCOPES);
        }
        validator(['scopes' => $scopes], [
            'scopes' => ['array', 'list'],
            'scopes.*' => ['string', 'in:'.implode(',', array_keys(self::SCOPES))],
        ])->validate();

        return array_values(array_unique($scopes));
    }

    private function locked(callable $operation): array
    {
        return Cache::store(config('queue.catalog_lock_store'))->lock('catalog-data-integrity', 3600)->block(15, function () use ($operation): array {
            if (ProductTransfer::query()->where('direction', 'import')->whereNotIn('format', ['zip', 'data'])->whereIn('status', ['pending', 'running'])->exists()
                || DB::table('product_transfer_media')->whereIn('status', ['pending', 'running'])->exists()) {
                throw new RuntimeException('Devam eden ürün aktarımı veya görsel dönüşümü var.');
            }

            return $operation();
        });
    }

    private function snapshot(?ZipArchive $zip, array $scopes): array
    {
        $manifest = ['version' => 1, 'scopes' => $scopes, 'categories' => [], 'products' => [], 'media' => [], 'settings' => [], 'settings_files' => [], 'files' => []];
        $categories = Category::query()->pluck('slug', 'id');
        foreach (in_array('categories', $scopes, true) ? Category::query()->lazyById() : [] as $category) {
            $attributes = Arr::only($category->getAttributes(), $category->getFillable());
            $attributes['parent_slug'] = $this->categorySlug($categories->all(), $category->parent_id);
            unset($attributes['parent_id']);
            $this->omitDefaultCanonical($attributes, 'category');
            $manifest['categories'][$category->slug] = $attributes;
        }
        $products = Product::query()->pluck('uuid', 'id');
        foreach (in_array('products', $scopes, true) ? Product::query()->lazyById() : [] as $product) {
            $attributes = Arr::only($product->getAttributes(), $product->getFillable());
            $attributes['category_slug'] = $this->categorySlug($categories->all(), $product->category_id);
            $attributes['specifications'] = $product->specifications;
            unset($attributes['category_id']);
            $this->omitDefaultCanonical($attributes, 'product');
            $manifest['products'][$product->uuid] = $attributes;
        }
        $owners = [(new Product)->getMorphClass() => ['product', $products], (new Category)->getMorphClass() => ['category', $categories]];
        foreach (in_array('media', $scopes, true) ? CatalogMedia::query()->whereIn('model_type', array_keys($owners))->lazyById() : [] as $media) {
            if ($zip === null && ($media->collection_name === 'documents'
                || ($media->model_type === (new Category)->getMorphClass() && in_array('products', $scopes, true) && ! in_array('categories', $scopes, true)))) {
                continue;
            }
            [$type, $identities] = $owners[$media->model_type];
            $owner = $identities->get($media->model_id);
            if ($owner === null) {
                continue;
            }
            $record = Arr::only($media->getAttributes(), self::MEDIA_FIELDS);
            $record['owner_type'] = $type;
            $record['owner'] = $owner;
            $this->validateMedia($media->uuid, $record);
            if ($type === 'product' && $media->product_uuid !== $owner) {
                throw new RuntimeException('Kaynak medyanın ürün UUID değeri uyuşmuyor · '.$media->uuid);
            }
            $directory = (new CatalogPathGenerator)->getPath($media);
            if ($zip === null) {
                [$record['source_model_id'], $record['source_media_id']] = explode('/', rtrim($directory, '/'));
                $manifest['media'][$media->uuid] = $record;

                continue;
            }

            foreach (Storage::disk($media->disk)->allFiles($directory) as $file) {
                $relative = substr($file, strlen($directory));
                $this->validateFileName($relative, true);
                $entry = 'media/'.$media->uuid.'/'.$relative;
                $manifest['files'][$entry] = $this->addFile($zip, $media->disk, $file, $entry);
            }
            if (($manifest['files']['media/'.$media->uuid.'/'.$media->file_name] ?? null) !== $media->original_checksum) {
                throw new RuntimeException('Kaynak medya dosyası veya özeti uyuşmuyor · '.$media->uuid);
            }
            $manifest['media'][$media->uuid] = $record;
        }
        foreach (in_array('settings', $scopes, true) ? DB::table('settings')->whereIn('group', self::SETTINGS_GROUPS)->orderBy('id')->get(['group', 'name', 'payload']) : [] as $setting) {
            $manifest['settings'][] = (array) $setting;
            if ($zip !== null && in_array($setting->group, ['branding', 'seo'], true)) {
                $payload = json_decode($setting->payload, true, 512, JSON_THROW_ON_ERROR);
                foreach (Arr::flatten([$payload]) as $file) {
                    if (is_string($file) && preg_match('~^(?:site-branding|seo)/[^/]+$~D', $file)) {
                        $this->validateSettingsPath($file);
                        $entry = 'settings/'.$file;
                        $manifest['files'][$entry] ??= $this->addFile($zip, 'public', $file, $entry);
                    }
                }
            }
        }
        $manifest['settings_files'] = array_map(fn (string $entry): string => substr($entry, 9), array_values(array_filter(array_keys($manifest['files']), fn (string $entry): bool => str_starts_with($entry, 'settings/'))));

        return $manifest;
    }

    private function omitDefaultCanonical(array &$attributes, string $kind): void
    {
        $default = rtrim((string) config('app.url'), '/').route($kind.'.show', ['slug' => $attributes['slug']], false);
        if (($attributes['canonical_url'] ?? null) === $default) {
            $attributes['canonical_url'] = null;
        }
    }

    private function categorySlug(array $categories, ?int $id): ?string
    {
        if ($id !== null && ! isset($categories[$id])) {
            throw new RuntimeException('Paket kapsamı dışında bir kategori ilişkisi var · '.$id);
        }

        return $categories[$id] ?? null;
    }

    private function saveCategories(array $records): array
    {
        $categories = [];
        foreach ($records as $slug => $attributes) {
            $category = Category::withTrashed()->where('slug', $slug)->lockForUpdate()->first() ?? new Category;
            if ($category->trashed()) {
                throw new RuntimeException('Kategori çöp kutusunda · '.$slug);
            }
            $category->fill(Arr::except($attributes, ['parent_id', 'parent_slug']))->save();
            if ($category->slug !== $slug) {
                throw new RuntimeException('Kategori adresi hedefle uyuşmuyor · '.$slug);
            }
            $categories[$slug] = $category;
        }
        foreach ($records as $slug => $attributes) {
            $parent = $attributes['parent_slug'];
            $targetParent = $parent === null ? null : ($categories[$parent] ?? Category::query()->where('slug', $parent)->lockForUpdate()->first());
            if ($parent !== null && $targetParent === null) {
                throw new RuntimeException('Üst kategori pakette bulunamadı · '.$parent);
            }
            $categories[$slug]->update(['parent_id' => $targetParent?->id]);
        }

        return $categories;
    }

    private function saveProducts(array $records, array $categories): array
    {
        $products = [];
        foreach ($records as $uuid => $attributes) {
            $product = Product::withTrashed()->where('uuid', $uuid)->lockForUpdate()->first() ?? new Product;
            if ($product->trashed()) {
                throw new RuntimeException('Ürün çöp kutusunda · '.$uuid);
            }
            $category = $attributes['category_slug'];
            $targetCategory = $category === null ? null : ($categories[$category] ?? Category::query()->where('slug', $category)->lockForUpdate()->first());
            if ($category !== null && $targetCategory === null) {
                throw new RuntimeException('Ürün kategorisi pakette bulunamadı · '.$category);
            }
            $product->fill(Arr::except($attributes, ['category_id', 'category_slug']));
            $product->forceFill(['uuid' => $uuid, 'category_id' => $targetCategory?->id])->save();
            if ($product->slug !== $attributes['slug']) {
                throw new RuntimeException('Ürün adresi hedefte başka bir kayıtla çakışıyor · '.$attributes['slug']);
            }
            $products[$uuid] = $product;
        }

        return $products;
    }

    private function saveMedia(?ZipArchive $zip, array $files, string $uuid, array $record, Product|Category $owner, array &$created): void
    {
        $attributes = Arr::only($record, self::MEDIA_FIELDS);
        $attributes['model_type'] = $owner->getMorphClass();
        $attributes['model_id'] = $owner->id;
        $attributes['product_uuid'] = $owner instanceof Product ? $owner->uuid : null;
        $existing = DB::table('media')->where('uuid', $uuid)->lockForUpdate()->first();
        $properties = json_decode($attributes['custom_properties'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);
        $storedProperties = json_decode($existing->custom_properties ?? '{}', true, 512, JSON_THROW_ON_ERROR);
        $storedDirectory = $storedProperties[CatalogPathGenerator::DIRECTORY_PROPERTY] ?? null;
        unset($properties[CatalogPathGenerator::DIRECTORY_PROPERTY]);
        if ($zip === null) {
            $directory = $record['source_model_id'].'/'.$record['source_media_id'];
            if (($storedDirectory !== null && $storedDirectory !== $directory)
                || CatalogMedia::query()->inCatalogDirectory($record['disk'], $directory)->where('uuid', '!=', $uuid)->lockForUpdate()->first()) {
                throw new RuntimeException('Görselin ilk depolama klasörü başka bir medya kaydıyla çakışıyor · '.$directory);
            }
            $file = $directory.'/'.$record['file_name'];
            if (! Storage::disk($record['disk'])->exists($file)) {
                throw new RuntimeException('Görseli yedekten ilk konumuna geri yükleyin · '.$record['disk'].'/'.$file);
            }
            if ($this->identity->checksum($record['disk'], $file) !== $record['original_checksum']) {
                throw new RuntimeException('Yedekteki görselin dosya özeti uyuşmuyor · '.$file);
            }
            $storedDirectory = $directory;
        }
        if ($storedDirectory !== null) {
            $properties[CatalogPathGenerator::DIRECTORY_PROPERTY] = $storedDirectory;
        }
        $attributes['custom_properties'] = json_encode($properties, JSON_THROW_ON_ERROR);
        if ($existing) {
            $sameOwner = (int) $existing->model_id === $owner->id;
            // A preloaded SQL row may still have the source numeric ID, even when its permanent owner is correct.
            $repairable = $owner instanceof Product && $existing->product_uuid === $owner->uuid
                && ! Product::withTrashed()->whereKey($existing->model_id)->where('uuid', $owner->uuid)->exists();
            if ((! $sameOwner && ! $repairable) || $existing->model_type !== $attributes['model_type']
                || $existing->product_uuid !== $attributes['product_uuid'] || $existing->disk !== $attributes['disk']
                || $existing->collection_name !== $attributes['collection_name'] || $existing->file_name !== $attributes['file_name']
                || $existing->original_checksum !== $attributes['original_checksum']) {
                throw new RuntimeException('Hedefte medya UUID veya sahiplik çakışması var · '.$uuid);
            }
            $id = $existing->id;
            DB::table('media')->where('id', $id)->update($attributes + ['updated_at' => now()]);
        } else {
            if (in_array($attributes['collection_name'], ['cover', 'social_image'], true)
                && DB::table('media')->where('model_type', $attributes['model_type'])->where('model_id', $owner->id)
                    ->where('collection_name', $attributes['collection_name'])->exists()) {
                throw new RuntimeException('Hedefte aynı tekli medya koleksiyonunda başka bir kayıt var · '.$uuid);
            }
            $id = DB::table('media')->insertGetId($attributes + ['created_at' => now(), 'updated_at' => now()]);
        }

        if ($zip === null) {
            return;
        }

        $prefix = 'media/'.$uuid.'/';
        $directory = $storedDirectory ?? $owner->id.'/'.$id;
        foreach ($record['entries'] as $relative) {
            $entry = $prefix.$relative;
            $this->copyFile($zip, $record['disk'], $directory.'/'.$relative, $entry, $files[$entry], $created);
        }
    }

    private function validateManifest(mixed &$manifest, bool $tables = false): void
    {
        if (! is_array($manifest) || ($manifest['version'] ?? null) !== 1) {
            throw new RuntimeException('Katalog paketinin sürümü desteklenmiyor.');
        }
        if (array_key_exists('scopes', $manifest)) {
            $manifest['scopes'] = $this->scopes($manifest['scopes']);
        }
        foreach (['categories', 'products', 'media', 'settings', 'settings_files', 'files'] as $key) {
            if (! is_array($manifest[$key] ?? null)) {
                throw new RuntimeException('Katalog envanteri eksik · '.$key);
            }
        }
        foreach ($manifest['categories'] as $slug => $record) {
            if (! is_array($record) || ($record['slug'] ?? null) !== $slug || ! array_key_exists('parent_slug', $record)) {
                throw new RuntimeException('Kategori envanteri geçersiz.');
            }
        }
        foreach ($manifest['products'] as $uuid => $record) {
            if (! Str::isUuid($uuid) || ! is_array($record) || ! is_string($record['slug'] ?? null) || ! array_key_exists('category_slug', $record)) {
                throw new RuntimeException('Ürün envanteri geçersiz.');
            }
        }
        foreach ($manifest['media'] as $uuid => $record) {
            $this->validateMedia($uuid, $record);
            if ($tables && ($record['collection_name'] === 'documents'
                || ! preg_match('/^[1-9][0-9]*$/D', (string) ($record['source_model_id'] ?? ''))
                || ! preg_match('/^[1-9][0-9]*$/D', (string) ($record['source_media_id'] ?? '')))) {
                throw new RuntimeException('Medya tablosundaki görsel yolu geçersiz · '.$uuid);
            }
            $manifest['media'][$uuid]['entries'] = [];
        }
        $settingsFiles = [];
        foreach ($manifest['settings_files'] as $path) {
            $this->validateSettingsPath($path);
            $settingsFiles['settings/'.$path] = true;
        }
        foreach ($manifest['settings'] as $record) {
            if (! is_array($record) || ! in_array($record['group'] ?? null, self::SETTINGS_GROUPS, true)
                || ! is_string($record['name'] ?? null) || ! is_string($record['payload'] ?? null)) {
                throw new RuntimeException('Site ayarı envanteri geçersiz.');
            }
            $payload = json_decode($record['payload'], true, 512, JSON_THROW_ON_ERROR);
            if (in_array($record['group'], ['branding', 'seo'], true)) {
                foreach (Arr::flatten([$payload]) as $path) {
                    if (is_string($path) && preg_match('~^(?:site-branding|seo)/[^/]+$~D', $path) && $tables) {
                        $this->validateSettingsPath($path);
                        $this->identity->checksum('public', $path);
                    } elseif (is_string($path) && preg_match('~^(?:site-branding|seo)/[^/]+$~D', $path) && ! isset($settingsFiles['settings/'.$path])) {
                        throw new RuntimeException('Site ayarının medya dosyası pakette yok · '.$path);
                    }
                }
            }
        }
        if (array_diff_key($settingsFiles, $manifest['files']) !== []) {
            throw new RuntimeException('Site ayarının dosya özeti eksik.');
        }

        foreach ($manifest['files'] as $entry => $checksum) {
            if (isset($settingsFiles[$entry])) {
                continue;
            }
            [$prefix, $uuid, $relative] = array_pad(explode('/', $entry, 3), 3, '');
            if ($prefix !== 'media' || ! isset($manifest['media'][$uuid])) {
                throw new RuntimeException('Paket dosyası geçerli bir medya kaydına bağlı değil.');
            }
            $this->validateFileName($relative, true);
            $manifest['media'][$uuid]['entries'][] = $relative;
        }
        if ($tables) {
            return;
        }
        foreach ($manifest['media'] as $uuid => $record) {
            if (($manifest['files']['media/'.$uuid.'/'.$record['file_name']] ?? null) !== $record['original_checksum']) {
                throw new RuntimeException('Medyanın asıl dosyası veya özeti eksik · '.$uuid);
            }
        }
    }

    private function validateMedia(string $uuid, array $record): void
    {
        $disk = match ($record['owner_type'] ?? null) {
            'product' => match ($record['collection_name'] ?? null) {
                'gallery', 'social_image' => 'product_images',
                'documents' => 'product_documents',
                default => null,
            },
            'category' => in_array($record['collection_name'] ?? null, ['cover', 'social_image'], true) ? 'category_images' : null,
            default => null,
        };
        if (! Str::isUuid($uuid) || ($record['uuid'] ?? null) !== $uuid || $disk === null || ($record['disk'] ?? null) !== $disk
            || ! in_array($record['conversions_disk'] ?? null, [null, $disk], true) || ! is_string($record['owner'] ?? null)
            || ! preg_match('/^[a-f0-9]{64}$/D', $record['original_checksum'] ?? '')) {
            throw new RuntimeException('Paket medya bilgisi geçersiz · '.$uuid);
        }
        $this->validateFileName($record['file_name'] ?? '');
    }

    private function validateSettingsPath(string $path): void
    {
        if (! preg_match('~^(?:site-branding|seo)/([^/]+)$~D', $path, $parts)) {
            throw new RuntimeException('Site ayarı medya yolu geçersiz.');
        }
        $this->validateFileName($parts[1]);
    }

    private function validateFileName(string $path, bool $subdirectory = false): void
    {
        $prefix = $subdirectory ? '(?:(?:conversions|responsive-images)/)?' : '';
        if (! preg_match('~^'.$prefix.'[^./\\\\\x00-\x1f][^/\\\\\x00-\x1f]*\.(?:jpe?g|png|webp|pdf)$~iD', $path)
            || str_contains($path, '..') || strpbrk($path, ':*?"<>|') !== false
            || preg_match('~\.(?:php\d*|phtml|phar|cgi|pl|shtml)\.~i', $path)) {
            throw new RuntimeException('Paket dosya adı geçersiz · '.$path);
        }
    }

    private function addFile(ZipArchive $zip, string $disk, string $path, string $entry): string
    {
        $checksum = $this->identity->checksum($disk, $path);
        if (! $zip->addFile(Storage::disk($disk)->path($path), $entry)) {
            throw new RuntimeException('Paket dosyası eklenemedi · '.$path);
        }

        return $checksum;
    }

    private function open(string $path): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('Katalog ZIP dosyası açılamadı.');
        }

        return $zip;
    }

    private function verifyFiles(ZipArchive $zip, array $files): void
    {
        if ($zip->numFiles !== count($files) + 1) {
            throw new RuntimeException('ZIP içeriği paket envanteriyle uyuşmuyor.');
        }
        foreach ($files as $entry => $checksum) {
            $stat = $zip->statName($entry);
            if (! $stat || $stat['size'] > 16 * 1024 * 1024 || ! is_string($checksum) || ! preg_match('/^[a-f0-9]{64}$/D', $checksum)) {
                throw new RuntimeException('Paket dosyası eksik veya geçersiz · '.$entry);
            }
            $stream = $zip->getStream($entry);
            if ($stream === false) {
                throw new RuntimeException('Paket dosyası okunamadı · '.$entry);
            }
            try {
                $header = fread($stream, 8192);
                $mime = match (strtolower(pathinfo($entry, PATHINFO_EXTENSION))) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    'pdf' => 'application/pdf',
                    default => null,
                };
                if ($header === false || $mime === null || (new \finfo(FILEINFO_MIME_TYPE))->buffer($header) !== $mime) {
                    throw new RuntimeException('Paket dosyasının içeriği ve uzantısı uyuşmuyor · '.$entry);
                }
                $hash = hash_init('sha256');
                hash_update($hash, $header);
                hash_update_stream($hash, $stream);
                if (hash_final($hash) !== $checksum) {
                    throw new RuntimeException('Paket dosyasının özeti uyuşmuyor · '.$entry);
                }
            } finally {
                fclose($stream);
            }
        }
    }

    private function copyFile(ZipArchive $zip, string $disk, string $path, string $entry, string $checksum, array &$created): void
    {
        $storage = Storage::disk($disk);
        if ($storage->exists($path)) {
            if ($this->identity->checksum($disk, $path) !== $checksum) {
                throw new RuntimeException('Hedefte farklı içerikli dosya var · '.$path);
            }

            return;
        }
        $stream = $zip->getStream($entry);
        if ($stream === false) {
            throw new RuntimeException('Paket dosyası okunamadı · '.$entry);
        }
        try {
            $created[] = [$disk, $path];
            if (! $storage->put($path, $stream) || $this->identity->checksum($disk, $path) !== $checksum) {
                throw new RuntimeException('Hedef medya dosyası doğrulanamadı · '.$path);
            }
        } finally {
            fclose($stream);
        }
    }

    private function counts(array $manifest): array
    {
        return array_map('count', Arr::only($manifest, ['categories', 'products', 'media', 'settings']));
    }
}
