<?php

namespace App\Models;

use App\Media\CatalogPathGenerator;
use App\Models\Concerns\DeletesMediaTransactionally;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CatalogMedia extends Media
{
    use DeletesMediaTransactionally;

    public function scopeInCatalogDirectory(Builder $query, string $disk, string $directory): Builder
    {
        [$ownerId, $mediaId] = explode('/', rtrim($directory, '/'));
        $property = 'custom_properties->'.CatalogPathGenerator::DIRECTORY_PROPERTY;

        return $query->where('disk', $disk)->where(fn (Builder $media): Builder => $media
            ->where($property, rtrim($directory, '/'))
            ->orWhere(fn (Builder $default): Builder => $default
                ->whereKey($mediaId)->where('model_id', $ownerId)->whereNull($property)));
    }

    protected static function booted(): void
    {
        static::saving(function (CatalogMedia $media): void {
            $properties = json_decode($media->getRawOriginal('custom_properties') ?? 'null', true);
            if ($media->getCustomProperty(CatalogPathGenerator::DIRECTORY_PROPERTY)
                !== ($properties[CatalogPathGenerator::DIRECTORY_PROPERTY] ?? null)) {
                throw ValidationException::withMessages(['media' => 'Medyanın kayıtlı depolama klasörü değiştirilemez.']);
            }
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
