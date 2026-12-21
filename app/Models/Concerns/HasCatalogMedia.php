<?php

namespace App\Models\Concerns;

use App\Media\ProductImageWidths;
use App\Models\Page;
use App\Models\Product;
use App\Services\ResponsiveImageService;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\File;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait HasCatalogMedia
{
    use DeletesMediaTransactionally, InteractsWithMedia;

    public function registerMediaCollections(): void
    {
        $accepts = fn (File $file): bool => in_array($file->mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)
            && in_array(strtolower(pathinfo($file->name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
            && $file->size <= 5 * 1024 * 1024;
        $disk = $this instanceof Product ? 'product_images' : 'category_images';
        $this->addMediaCollection('social_image')->useDisk($this instanceof Page ? 'public' : $disk)->acceptsFile($accepts)->singleFile();
        if ($this instanceof Page) {
            return;
        }
        if ($this instanceof Product) {
            $this->addMediaCollection('documents')->useDisk('product_documents')->acceptsFile(fn (File $file): bool => $file->mimeType === 'application/pdf' && strtolower(pathinfo($file->name, PATHINFO_EXTENSION)) === 'pdf' && $file->size <= 5 * 1024 * 1024);
        }
        $collection = $this->addMediaCollection($this instanceof Product ? 'gallery' : 'cover')
            ->useDisk($disk)->storeConversionsOnDisk($disk)->acceptsFile($accepts);
        if (! ($this instanceof Product)) {
            $collection->singleFile();
        }
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        if (config('media-library.defer_import_conversions', false)) {
            return;
        }
        if ($this instanceof Page || in_array($media?->collection_name, ['social_image', 'documents'], true)) {
            return;
        }
        $product = $this instanceof Product;
        $size = $product ? 480 : 360;
        $this->addMediaConversion('thumb')->fit(Fit::Max, $size, $size)->format('webp')->quality(80)->nonOptimized()->nonQueued();
        $detail = $this->addMediaConversion('detail')->fit(Fit::Max, $product ? 1400 : 960, $product ? 1100 : 960)
            ->format('webp')->quality(82)->nonOptimized()->nonQueued();
        if ($product) {
            $detail->withResponsiveImages()->withWidthCalculator(new ProductImageWidths);
        }
    }

    public function coverUrl(string $conversion = 'detail'): ?string
    {
        if ($this instanceof Product && $this->relationLoaded('coverMedia')) {
            return $this->coverMedia?->getAvailableUrl([$conversion]);
        }

        return $this->getFirstMedia($this instanceof Product ? 'gallery' : 'cover')?->getAvailableUrl([$conversion]);
    }

    /** @return array{src: string, srcset: string, width: int, height: int}|null */
    public function coverImage(): ?array
    {
        $media = $this instanceof Product && $this->relationLoaded('coverMedia')
            ? $this->coverMedia
            : $this->getFirstMedia($this instanceof Product ? 'gallery' : 'cover');
        if (! $media) {
            return null;
        }
        $url = $media->getAvailableUrl(['thumb']);
        if (! $media->hasGeneratedConversion('thumb')) {
            return ['src' => $url, 'srcset' => '', 'width' => 480, 'height' => 360];
        }

        return app(ResponsiveImageService::class)->make($media->getPath('thumb'), $url, [180, 240, 360, 480]);
    }
}
