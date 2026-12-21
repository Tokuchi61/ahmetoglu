<?php

namespace App\Settings;

use App\Services\ResponsiveImageService;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelSettings\Settings;

class BrandingSettings extends Settings
{
    public ?string $site_logo;

    public ?string $footer_logo;

    public ?string $favicon;

    public ?string $default_social_image;

    public ?string $default_product_image;

    public function imageUrl(string $field): ?string
    {
        if (! in_array($field, ['site_logo', 'footer_logo', 'favicon', 'default_social_image', 'default_product_image'], true)) {
            throw new \InvalidArgumentException('Geçersiz kurumsal görsel alanı.');
        }

        return $this->{$field} ? Storage::disk(config('settings.branding.disk'))->url($this->{$field}) : null;
    }

    public static function group(): string
    {
        return 'branding';
    }

    /** @return array{src: string, srcset: string, width: int, height: int}|null */
    public function imageSources(string $field): ?array
    {
        $url = $this->imageUrl($field);
        if (! $url) {
            return null;
        }

        return app(ResponsiveImageService::class)->make(
            Storage::disk(config('settings.branding.disk'))->path($this->{$field}),
            $url,
            in_array($field, ['site_logo', 'footer_logo'], true) ? [216, 432, 648] : [240, 360, 480],
            in_array($field, ['site_logo', 'footer_logo'], true) ? 'logo' : ($field === 'default_product_image' ? 'product-card' : 'natural'),
        );
    }
}
