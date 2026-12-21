<?php

namespace App\Models;

use App\Models\Concerns\DeletesMediaTransactionally;
use App\Services\ResponsiveImageService;
use Database\Factories\SlideFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Slide extends Model implements HasMedia
{
    /** @use HasFactory<SlideFactory> */
    use DeletesMediaTransactionally, HasFactory, InteractsWithMedia, SoftDeletes;

    protected $fillable = ['title', 'eyebrow', 'description', 'image_alt', 'primary_label', 'primary_url', 'secondary_label', 'secondary_url', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (['mobile' => 768, 'desktop' => 1920] as $name => $width) {
            $this->addMediaConversion($name)->performOnCollections('background')
                ->fit(Fit::Max, $width, $width)->format('webp')->quality(82)->nonOptimized()->nonQueued();
        }
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('background')->useDisk('public')->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /** @return array{src: string, srcset: string, width: int, height: int} */
    public function backgroundImage(): array
    {
        $media = $this->getFirstMedia('background');
        $conversion = $media?->hasGeneratedConversion('desktop') ? 'desktop' : '';

        return app(ResponsiveImageService::class)->make(
            $media ? $media->getPath($conversion) : public_path('images/home/electrical-panel.webp'),
            $media ? $media->getUrl($conversion) : asset('images/home/electrical-panel.webp'),
            [768, 1280, 1600, 1920],
        );
    }
}
