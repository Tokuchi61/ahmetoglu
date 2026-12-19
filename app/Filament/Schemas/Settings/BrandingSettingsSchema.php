<?php

namespace App\Filament\Schemas\Settings;

use App\Settings\BrandingSettings;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class BrandingSettingsSchema
{
    /** @return array<Component> */
    public static function components(): array
    {
        return [
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('Logo ve site simgesi')->icon(Heroicon::OutlinedPhoto)->compact()
                    ->description('Üst bilgi, alt bilgi ve tarayıcı sekmesinde kullanılacak kurumsal görseller.')
                    ->columns(['default' => 1, 'sm' => 2])->schema([
                        self::imageUpload('site_logo', 'Site logosu'),
                        self::imageUpload('footer_logo', 'Alt bilgi logosu'),
                        self::imageUpload('favicon', 'Site simgesi (favicon)')->acceptedFileTypes(['image/png'])->maxSize(512)
                            ->helperText('PNG biçiminde, en fazla 512 KB.'),
                    ]),
                Section::make('Varsayılan görseller')->icon(Heroicon::OutlinedRectangleStack)->compact()
                    ->description('Özel bir görsel seçilmediğinde kullanılacak paylaşım ve ürün görselleri.')
                    ->columns(['default' => 1, 'md' => 2])->schema([
                        self::imageUpload('default_social_image', 'Sosyal paylaşım görseli'),
                        self::imageUpload('default_product_image', 'Ürün görseli'),
                    ]),
            ]),
        ];
    }

    protected static function imageUpload(string $field, string $label): FileUpload
    {
        return FileUpload::make($field)->label($label)->image()
            ->previewable()->imagePreviewHeight('140')->openable()
            ->disk(config('settings.branding.disk'))
            ->directory(config('settings.branding.directory'))
            ->visibility('public')->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
            ->maxSize(2048)->rules(['dimensions:max_width=4096,max_height=4096'])
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === app(BrandingSettings::class)->{$field})
            ->validationMessages([
                'image' => 'Geçerli bir görsel yükleyin.',
                'mimetypes' => 'Bu alan için izin verilen görsel biçimlerinden birini kullanın.',
                'max' => 'Görsel izin verilen dosya boyutunu aşıyor.',
                'dimensions' => 'Görselin genişliği ve yüksekliği en fazla 4096 piksel olabilir.',
                'tampered' => 'Bu görsel dosyasını kullanma yetkiniz yok.',
                'file' => 'Geçerli bir görsel dosyası yükleyin.',
            ])
            ->helperText('PNG, JPEG veya WebP; en fazla 2 MB ve 4096 × 4096 piksel.');
    }
}
