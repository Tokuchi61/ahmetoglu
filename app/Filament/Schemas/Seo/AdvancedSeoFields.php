<?php

namespace App\Filament\Schemas\Seo;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Text;

final class AdvancedSeoFields
{
    /** @return list<Component> */
    public static function fields(string $prefix): array
    {
        return [
            TextInput::make($prefix.'canonical_url')->label('Tercih edilen adres (canonical)')->placeholder('Otomatik sayfa adresi')->rule('url:http,https')->maxLength(2048)->live(onBlur: true)->columnSpanFull()->validationMessages(['url' => 'Geçerli bir HTTP veya HTTPS adresi girin.']),
            Select::make($prefix.'is_indexable')->label('Dizine ekleme')->placeholder('Genel ayarı kullan')->options([1 => 'İzin ver', 0 => 'Engelle'])->live(),
            Select::make($prefix.'is_followable')->label('Bağlantı takibi')->placeholder('Genel ayarı kullan')->options([1 => 'İzin ver', 0 => 'Engelle'])->live(),
            Toggle::make($prefix.'use_title_suffix')->label('Genel başlık son ekini kullan')->default(true)->live(),
            Text::make('Genel indeksleme kapalıysa her iki işlem de engellenir. Dizine kapalı veya farklı bir canonical adresi olan içerikler site haritasına eklenmez. Yapılandırılmış verileri Site Ayarları → SEO Ayarları bölümünden yönetebilirsiniz.')->columnSpanFull(),
        ];
    }
}
