<?php

namespace App\Filament\Schemas\Seo;

use App\Filament\Components\SeoPreview;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

final class SeoFields
{
    /** @return list<Component> */
    public static function components(string $kind, bool $profile = false): array
    {
        $prefix = $profile ? 'profiles.'.$kind.'.' : '';

        return [
            Grid::make(1)->columnSpanFull()->schema([
                Tabs::make('seo-'.$kind)->columnSpan(1)->tabs([
                    Tab::make('Arama motorları')->columns(['default' => 1, 'md' => 2])->schema([
                        TextInput::make($prefix.'meta_title')->label('SEO başlığı')->maxLength(160)->placeholder('Otomatik başlık')->live(debounce: 450),
                        TextInput::make($prefix.'focus_keyword')->label('Odak anahtar kelime')->maxLength(120)->helperText('İsteğe bağlıdır. Yalnızca analizde kullanılır.')->live(debounce: 450),
                        Textarea::make($prefix.'meta_description')->label('SEO açıklaması')->maxLength(320)->rows(3)->columnSpanFull()->placeholder('Otomatik açıklama')->live(debounce: 450),
                    ]),
                    Tab::make('Sosyal medya')->columns(['default' => 1, 'md' => 2])->schema(SocialFields::fields($kind, $prefix)),
                    Tab::make('Gelişmiş')->columns(['default' => 1, 'md' => 2])->schema(AdvancedSeoFields::fields($prefix)),
                ]),
                SeoPreview::make($kind, $profile)->columnSpanFull(),
            ]),
        ];
    }
}
