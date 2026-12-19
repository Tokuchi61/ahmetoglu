<?php

namespace App\Services;

use App\Models\CatalogMedia;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CatalogIdentityService
{
    public function recordChecksum(Media $media): void
    {
        if (! Str::isUuid($media->uuid)) {
            $this->reject('Medyanın kalıcı kimliği eksik veya geçersiz.');
        }
        if ($media->model_type === (new Product)->getMorphClass()) {
            $owner = Product::withTrashed()->find($media->model_id);
            if (! $owner || $owner->uuid !== $media->product_uuid) {
                $this->reject('Medyanın kayıtlı ürün kimliği uyuşmuyor.');
            }
        }
        $checksum = $this->checksum($media->disk, $media->getPathRelativeToRoot());
        if ($media->original_checksum && $media->original_checksum !== $checksum) {
            $this->reject('Görsel dosyasının içeriği kayıtlı özetiyle uyuşmuyor.');
        }
        if (! $media->original_checksum) {
            $media->forceFill(['original_checksum' => $checksum])->save();
        }
    }

    public function checksum(string $disk, string $path): string
    {
        $storage = Storage::disk($disk);
        $root = realpath($storage->path(''));
        $resolved = realpath($storage->path($path));
        if ($root === false || $resolved === false || ! is_file($resolved)
            || ! str_starts_with($resolved, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            $this->reject('Medya dosyası bulunamadı veya izin verilen klasörün dışında.');
        }
        $expectedPath = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $samePath = PHP_OS_FAMILY === 'Windows' ? strcasecmp($resolved, $expectedPath) === 0 : $resolved === $expectedPath;
        if (! $samePath) {
            $this->reject('Medya yolu başka bir dosyaya yönleniyor. Sembolik bağlantıdan görsel eşleştirilemez.');
        }
        $checksum = hash_file('sha256', $resolved);
        if ($checksum === false) {
            $this->reject('Medya dosyası okunamadı.');
        }

        return $checksum;
    }

    /** @return array{uuid: string, path: string, checksum: string} */
    public function reference(Product $product, Media $media): array
    {
        if ($media->product_uuid !== $product->uuid || $media->model_type !== $product->getMorphClass()
            || (int) $media->model_id !== (int) $product->id) {
            $this->reject('Görselin kayıtlı ürün kimliği uyuşmuyor.');
        }
        $checksum = $this->checksum($media->disk, $media->getPathRelativeToRoot());
        if (! $media->original_checksum || $checksum !== $media->original_checksum) {
            $this->reject('Görselin dosya özeti uyuşmuyor. Medya bütünlük denetimi gerekiyor.');
        }

        return ['uuid' => $media->uuid, 'path' => $media->getPathRelativeToRoot(), 'checksum' => $checksum];
    }

    /**
     * @param  array<string, string|null>  $data
     * @return list<array{path: string, source: string, uuid: string|null, checksum: string}>
     */
    public function imageSources(Product $product, array $data): array
    {
        $paths = $this->lines($data['image_paths'] ?? null);
        $uuids = $this->lines($data['media_uuids'] ?? null);
        $checksums = $this->lines($data['image_checksums'] ?? null);
        if (($uuids !== [] && count($uuids) !== count($paths)) || ($checksums !== [] && count($checksums) !== count($paths))) {
            $this->reject('Görsel yolu, medya UUID ve dosya özeti sayıları eşleşmiyor.');
        }

        $sources = [];
        foreach ($paths as $index => $entry) {
            $path = Str::chopStart(str_replace('\\', '/', $entry), ['/storage/images/product/', 'storage/images/product/']);
            if (preg_match('~^(?!/)(?!.*(?:^|/)\.{1,2}(?:/|$))[^:\x00-\x1f]+\.(?:jpe?g|png|webp)$~i', $path) !== 1) {
                $this->reject('Görsel yolu ürün görselleri klasörüne göre JPEG, PNG veya WebP olmalıdır.');
            }
            $uuid = $uuids[$index] ?? null;
            $expected = $checksums[$index] ?? null;
            if (($uuid && ! Str::isUuid($uuid)) || ($expected && preg_match('/^[a-f0-9]{64}$/', $expected) !== 1)) {
                $this->reject('Görsel UUID veya dosya özeti geçersiz.');
            }

            $byPath = null;
            if (preg_match('~^([0-9]+)/([0-9]+)/[^/]+$~', $path, $matches)) {
                $byPath = CatalogMedia::query()->whereKey($matches[2])->where('disk', 'product_images')->first();
                if ($byPath && $byPath->getPathRelativeToRoot() !== $path) {
                    $this->reject('Görsel yolu medya kaydıyla uyuşmuyor.');
                }
            }
            $byUuid = $uuid ? CatalogMedia::query()->where('uuid', $uuid)->first() : null;
            if ($byPath && $byUuid && $byPath->uuid !== $byUuid->uuid) {
                $this->reject('Görsel yolu ile medya UUID farklı kayıtlara ait.');
            }
            $existing = $byUuid ?? $byPath;
            if ($existing) {
                if ($uuid && $existing->uuid !== $uuid) {
                    $this->reject('Medya UUID ile görsel yolu çakışıyor.');
                }
                if ($existing->disk !== 'product_images' || $existing->collection_name !== 'gallery') {
                    $this->reject('Görsel bir ürün galerisi kaydı olmalıdır.');
                }
                $reference = $this->reference($product, $existing);
                if ($expected && $expected !== $reference['checksum']) {
                    $this->reject('Aktarım dosyasındaki görsel özeti uyuşmuyor.');
                }

                continue;
            }

            if (! str_starts_with($path, 'incoming/'.$product->uuid.'/')) {
                $this->reject('Yeni görsel incoming/ürün-UUID/ klasöründe bulunmalıdır. Sahipsiz ID yolları otomatik bağlanamaz.');
            }
            $claimed = CatalogMedia::query()->where('product_uuid', $product->uuid)->where('disk', 'product_images')
                ->where('custom_properties->import_source', $path)->first();
            if ($claimed) {
                $this->reference($product, $claimed);
                if (Storage::disk('product_images')->exists($path) && $this->checksum('product_images', $path) !== $claimed->original_checksum) {
                    $this->reject('Daha önce eklenen kaynak görselin içeriği değişmiş.');
                }
                if ($uuid && $claimed->uuid !== $uuid) {
                    $this->reject('Bu kaynak daha önce farklı bir medya UUID ile eklenmiş.');
                }
                if ($expected && $expected !== $claimed->original_checksum) {
                    $this->reject('Kaynağın dosya özeti uyuşmuyor.');
                }

                continue;
            }

            $checksum = $this->checksum('product_images', $path);
            $source = Storage::disk('product_images')->path($path);
            $size = @getimagesize($source);
            if (! $size || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
                || $size[0] > 5000 || $size[1] > 5000 || filesize($source) > 5 * 1024 * 1024) {
                $this->reject('Görsel okunamadı veya boyut sınırını aşıyor.');
            }
            if ($expected && $expected !== $checksum) {
                $this->reject('Yeni görselin dosya özeti uyuşmuyor.');
            }
            $sources[$path] = ['path' => $path, 'source' => $source, 'uuid' => $uuid, 'checksum' => $checksum];
        }

        return array_values($sources);
    }

    /** @return list<string> */
    private function lines(?string $value): array
    {
        return $value === null ? [] : array_values(array_filter(array_map(trim(...), preg_split('/[\r\n|]+/', $value)), fn (string $part): bool => $part !== ''));
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['image_paths' => $message]);
    }
}
