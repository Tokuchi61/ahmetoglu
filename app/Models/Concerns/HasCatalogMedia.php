<?php

namespace App\Models\Concerns;

use App\Models\Product;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\File;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait HasCatalogMedia
{
    use InteractsWithMedia;

    public function registerMediaCollections(): void
    {
        $accepts = fn (File $file): bool => in_array($file->mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)
            && in_array(strtolower(pathinfo($file->name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
            && $file->size <= 5 * 1024 * 1024;
        $disk = $this instanceof Product ? 'product_images' : 'category_images';
        $collection = $this->addMediaCollection($this instanceof Product ? 'gallery' : 'cover')
            ->useDisk($disk)->storeConversionsOnDisk($disk)->acceptsFile($accepts);
        if (! ($this instanceof Product)) {
            $collection->singleFile();
        }
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Max, 480, 480)->format('webp')->quality(85)->nonOptimized()->nonQueued();
        $this->addMediaConversion('detail')->fit(Fit::Max, 1400, 1100)->format('webp')->quality(85)->withResponsiveImages()->nonOptimized()->nonQueued();
    }

    public function coverUrl(string $conversion = 'detail'): ?string
    {
        return $this->getFirstMedia($this instanceof Product ? 'gallery' : 'cover')?->getAvailableUrl([$conversion]);
    }
}
