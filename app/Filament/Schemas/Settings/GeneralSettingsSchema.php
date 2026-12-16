<?php

namespace App\Filament\Schemas\Settings;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class GeneralSettingsSchema
{
    /** @return array<Component> */
    public static function components(): array
    {
        return [
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Section::make('Site ve şirket bilgileri')->icon(Heroicon::OutlinedBuildingOffice2)->compact()
                    ->description('Sitenin adı, şirket bilgileri ve ziyaretçilere gösterilecek kısa tanıtım.')
                    ->columnSpan(['lg' => 2])->columns(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('site_name')->rule('string')->label('Site adı')->required()->maxLength(255),
                        TextInput::make('company_legal_name')->rule('string')->label('Şirketin ticari unvanı')->maxLength(255),
                        TextInput::make('site_slogan')->rule('string')->label('Site sloganı')->maxLength(255)->columnSpanFull(),
                        Textarea::make('company_description')->rule('string')->label('Kısa şirket açıklaması')->maxLength(1000)->rows(3)->columnSpanFull(),
                        TextInput::make('copyright_text')->rule('string')->label('Telif hakkı metni')->maxLength(255)->columnSpanFull(),
                    ]),
                Section::make('Yayın durumu')->icon(Heroicon::OutlinedGlobeAlt)->compact()
                    ->description('Herkese açık sitenin erişim durumunu yönetin.')->schema([
                        Toggle::make('maintenance_mode')->label('Bakım modunu aç')->required()->inline(false)
                            ->helperText('Açıkken ziyaretçilere bakım bildirimi gösterilir. Yönetim paneli erişimi devam eder.'),
                    ]),
            ]),
        ];
    }
}
