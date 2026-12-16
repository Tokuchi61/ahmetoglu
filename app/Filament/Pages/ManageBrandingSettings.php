<?php

namespace App\Filament\Pages;

use App\Settings\BrandingSettings;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageBrandingSettings extends SiteSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string $settings = BrandingSettings::class;

    protected static ?string $title = 'Kurumsal Kimlik';

    protected static ?string $slug = 'settings/branding';

    protected static ?int $navigationSort = 2;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->imageUpload('site_logo', 'Site logosu'),
                $this->imageUpload('footer_logo', 'Alt bilgi logosu'),
                $this->imageUpload('favicon', 'Site simgesi (favicon)')->acceptedFileTypes(['image/png'])->maxSize(512)
                    ->helperText('PNG biçiminde, en fazla 512 KB.'),
                $this->imageUpload('default_social_image', 'Varsayılan sosyal paylaşım görseli'),
                $this->imageUpload('default_product_image', 'Varsayılan ürün görseli'),
            ]);
    }

    protected function imageUpload(string $field, string $label): FileUpload
    {
        return FileUpload::make($field)->label($label)->image()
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
