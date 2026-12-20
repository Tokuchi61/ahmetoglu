<?php

namespace App\Filament\Schemas\Seo;

use App\Filament\Components\ManagedFileUpload as FileUpload;
use App\Filament\Schemas\CatalogFields;
use App\Settings\SeoSettings;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

final class SocialFields
{
    /** @return list<Component> */
    public static function fields(string $kind, string $prefix): array
    {
        $disk = match ($kind) {
            'product' => 'product_images',
            'category' => 'category_images',
            default => 'public'
        };
        $image = $prefix === '' ? CatalogFields::image('social_image', 'Paylaşım görseli', $disk) :
            FileUpload::make($prefix.'social_image')->label('Paylaşım görseli')->disk('public')->directory('seo')->visibility('public')->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->rules(['image', 'dimensions:max_width=5000,max_height=5000'])
                ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === (app(SeoSettings::class)->profiles[$kind]['social_image'] ?? null))
                ->helperText('JPEG, PNG veya WebP. En fazla 5 MB ve 5000 × 5000 piksel.');
        $show = fn (Get $get): bool => (bool) $get($prefix.'custom_social');

        return [
            Toggle::make($prefix.'custom_social')->label('Paylaşım metinlerini özelleştir')->helperText('Kapalıyken SEO başlığı ve açıklaması kullanılır.')->columnSpanFull()->live(),
            TextInput::make($prefix.'og_title')->label('Paylaşım başlığı')->maxLength(255)->visible($show)->dehydratedWhenHidden()->live(debounce: 450),
            Textarea::make($prefix.'og_description')->label('Paylaşım açıklaması')->maxLength(500)->visible($show)->dehydratedWhenHidden()->live(debounce: 450),
            $image->columnSpanFull()->live(),
            TextInput::make($prefix.'og_image_alt')->label('Görselin alternatif metni')->maxLength(255)->live(debounce: 450),
        ];
    }
}
