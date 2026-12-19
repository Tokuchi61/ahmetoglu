<?php

namespace App\Filament\Resources\Slides\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class SlideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['default' => 1, 'lg' => 2])->schema([
                    Section::make('Slayt içeriği')->columns(2)->schema([
                        TextInput::make('eyebrow')->label('Üst metin')->maxLength(100),
                        TextInput::make('title')->label('Başlık')->helperText('Boş bırakırsanız site sloganı kullanılır.')->maxLength(160),
                        Textarea::make('description')->label('Açıklama')->rows(3)->maxLength(450)->columnSpanFull(),
                    ]),
                    Section::make('İsteğe bağlı düğmeler')->description('Site içi yol (/urunler), bölüm (#iletisim) veya https:// ile başlayan adres girin.')->columns(2)->schema([
                        ...self::buttonFields('primary', 'Birinci'),
                        ...self::buttonFields('secondary', 'İkinci'),
                    ]),
                    Section::make('Arka plan')->schema([
                        SpatieMediaLibraryFileUpload::make('background')->label('Görsel')->collection('background')->disk('public')
                            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->rules(['image', 'dimensions:max_width=5000,max_height=5000'])
                            ->validationMessages(['dimensions' => 'Görsel en fazla 5000 × 5000 piksel olabilir.'])
                            ->helperText('Yatay 16:9 görsel önerilir. JPG, PNG veya WebP, en fazla 5 MB ve 5000 × 5000 piksel. Görsel yüklenmezse elektrik panosu kullanılır.'),
                        TextInput::make('image_alt')->label('Görsel açıklaması')->maxLength(255),
                    ]),
                ]),
                Group::make()->columnSpan(1)->schema([
                    Section::make('Yayın ve sıralama')->schema([
                        TextInput::make('sort_order')->label('Gösterim sırası')->integer()->minValue(0)->maxValue(999999)->required()->default(0)->helperText('Küçük sayılar önce gösterilir.'),
                        Toggle::make('is_active')->label('Yayında')->helperText('Ana sayfada sıralamaya göre ilk 10 aktif slayt gösterilir.')->default(true),
                    ]),
                ]),
            ]),
        ]);
    }

    /** @return list<TextInput> */
    private static function buttonFields(string $prefix, string $name): array
    {
        return [
            TextInput::make($prefix.'_label')->label($name.' düğme metni')->maxLength(50)->requiredWith($prefix.'_url')->validationMessages(['required_with' => 'Bağlantı için düğme metni girin.']),
            TextInput::make($prefix.'_url')->label($name.' düğme bağlantısı')->maxLength(1024)->requiredWith($prefix.'_label')
                ->regex('~^(?:/(?!/)|#[a-zA-Z]|https://[a-zA-Z0-9])[^\s\\\\]*$~D')
                ->validationMessages(['required_with' => 'Düğme bağlantısı girin.', 'regex' => 'Geçerli bir site içi yol, bölüm veya HTTPS adresi girin.']),
        ];
    }
}
