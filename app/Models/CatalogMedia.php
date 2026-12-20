<?php

namespace App\Models;

use App\Models\Concerns\DeletesMediaTransactionally;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CatalogMedia extends Media
{
    use DeletesMediaTransactionally;

    protected static function booted(): void
    {
        static::saving(function (CatalogMedia $media): void {
            if ($media->exists && $media->isDirty(['model_type', 'model_id', 'disk', 'conversions_disk', 'file_name'])) {
                throw ValidationException::withMessages(['media' => 'Medyanın sahibi ve dosya konumu değiştirilemez. Yeni medya olarak yükleyin.']);
            }
            if (! $media->exists && blank($media->uuid)) {
                $media->uuid = (string) Str::uuid();
            }
            if (! Str::isUuid($media->uuid) || ($media->exists && $media->isDirty('uuid'))) {
                throw ValidationException::withMessages(['uuid' => 'Medyanın kalıcı kimliği geçersiz veya değiştirilmiş.']);
            }
            if ($media->exists && $media->getRawOriginal('original_checksum') && $media->isDirty('original_checksum')) {
                throw ValidationException::withMessages(['original_checksum' => 'Medyanın kayıtlı dosya özeti değiştirilemez.']);
            }

            $product = $media->model_type === (new Product)->getMorphClass()
                ? Product::withTrashed()->find($media->model_id)
                : null;
            $owner = $product?->uuid;
            if (($media->product_uuid && $media->product_uuid !== $owner)
                || ($media->exists && $media->getRawOriginal('product_uuid') && $media->getRawOriginal('product_uuid') !== $owner)) {
                throw ValidationException::withMessages(['image_paths' => 'Görsel başka bir ürüne ait. Medya sahipliği değiştirilemez.']);
            }
            if ($media->model_type === (new Product)->getMorphClass() && ! $owner) {
                throw ValidationException::withMessages(['image_paths' => 'Görselin ürün kimliği bulunamadı.']);
            }
            $media->product_uuid = $owner;
        });
    }
}
