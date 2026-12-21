<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\Reference;
use App\Models\Slide;
use App\Services\ResponsiveImageService;
use App\Settings\BrandingSettings;
use Illuminate\Console\Command;

final class OptimizePublicImages extends Command
{
    protected $signature = 'images:optimize';

    protected $description = 'Orijinalleri koruyarak logo, slayt, kategori ve ürün galerisinin WebP sürümlerini hazırlar.';

    public function handle(BrandingSettings $branding, ResponsiveImageService $images): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('PHP GD WebP desteği etkin olmalıdır.');

            return self::FAILURE;
        }
        foreach (['site_logo', 'footer_logo', 'default_product_image'] as $field) {
            $branding->imageSources($field);
        }
        $images->make(public_path('images/home/electrical-panel.webp'), asset('images/home/electrical-panel.webp'), [768, 1280, 1600, 1920]);
        Slide::with('media')->each(fn (Slide $slide) => $slide->backgroundImage());
        $count = 0;
        Product::with('media')->chunkById(100, function ($products) use (&$count, $images): void {
            foreach ($products as $product) {
                foreach ($product->getMedia('gallery') as $media) {
                    $images->prepareMedia($media);
                }
                $count++;
            }
        });
        Category::with('media')->each(fn (Category $category) => $category->coverImage());
        Reference::each(fn (Reference $reference) => $reference->logoSources());
        $this->info('Görsel hazırlığı tamamlandı. Kontrol edilen ürün: '.$count.'.');

        return self::SUCCESS;
    }
}
