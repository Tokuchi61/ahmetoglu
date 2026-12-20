<?php

namespace App\Services\Seo;

use App\Models\Catalog;
use App\Models\Product;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class SocialPreviewService
{
    public function __construct(private BrandingSettings $branding, private SeoSettings $settings) {}

    /** @param array<string,mixed> $data
     * @return array{string,string}
     */
    public function image(string $kind, array $data, ?Model $record): array
    {
        if ($record instanceof Catalog || ($data['catalog_preview'] ?? false)) {
            $path = $data['cover_path'] ?? $record?->cover_path;
            if (is_array($path)) {
                $path = reset($path);
            }
            if ($path instanceof TemporaryUploadedFile && $path->isPreviewable() && in_array($path->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                return [$path->temporaryUrl(), 'Katalog kapak görseli'];
            }
            if (is_string($path) && $path === $record?->cover_path && preg_match('~^catalog-covers/[^/\\\\]+$~D', $path) && Storage::disk('public')->exists($path)) {
                return [url(Storage::disk('public')->url($path)), 'Katalog kapak görseli'];
            }
            $record = null;
        }
        $cover = match ($kind) {
            'product' => 'gallery',
            'category' => 'cover',
            default => null
        };
        foreach (array_filter(['social_image', $cover]) as $key) {
            $file = $data[$key] ?? null;
            if (is_array($file)) {
                $file = reset($file);
            }
            $url = null;
            if ($file instanceof TemporaryUploadedFile) {
                if ($file->isPreviewable() && in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    $url = $file->temporaryUrl();
                }
            } elseif ($key === 'gallery' && $record instanceof Product && $record->relationLoaded('coverMedia') && ! array_key_exists($key, $data)) {
                $url = $record->coverUrl();
            } elseif ($record) {
                $media = $record->getMedia($key);
                $item = array_key_exists($key, $data) ? ($file ? $media->firstWhere('uuid', $file) : null) : $media->first();
                $url = $item?->getAvailableUrl(['detail']);
            } elseif (is_string($file) && $file !== '' && $file === ($this->settings->profiles[$kind]['social_image'] ?? null)) {
                $url = Storage::disk('public')->url($file);
            }
            if ($url) {
                return [url($url), $key === 'social_image' ? 'Özel paylaşım görseli' : 'Kapak görseli'];
            }
        }
        if ($kind === 'product' && $this->branding->default_product_image) {
            return [url($this->branding->imageUrl('default_product_image')), 'Varsayılan ürün görseli'];
        }
        if ($this->branding->default_social_image) {
            return [url($this->branding->imageUrl('default_social_image')), 'Kurumsal görsel'];
        }

        return [asset('images/home/electrical-panel.webp'), 'Sistem görseli'];
    }
}
