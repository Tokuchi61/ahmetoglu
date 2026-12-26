<?php

namespace App\Services;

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

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['image_paths' => $message]);
    }
}
