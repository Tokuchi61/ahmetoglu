<?php

namespace App\Filament\Resources\Announcements\Schemas;

use App\Models\Announcement;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                    Group::make()->columnSpan(['default' => 1, 'lg' => 2])->schema([
                        Section::make('Duyuru içeriği')->icon(Heroicon::OutlinedMegaphone)->schema([
                            TextInput::make('title')->label('Başlık')->required()->maxLength(255),
                            Textarea::make('description')->label('Açıklama')->required()->rows(5)->maxLength(2000),
                            Select::make('icon')->label('İkon')->options(Announcement::ICONS)
                                ->default('heroicon-o-megaphone')->required()->native(false)->live()
                                ->prefixIcon(fn (?string $state): string => array_key_exists($state ?? '', Announcement::ICONS) ? $state : 'heroicon-o-megaphone'),
                        ]),
                        Section::make('Bağlantı')->icon(Heroicon::OutlinedLink)->columns(2)->schema([
                            TextInput::make('link_url')->label('Bağlantı adresi')->url()->rules(['url:http,https'])->maxLength(2048),
                            TextInput::make('link_label')->label('Bağlantı metni')->maxLength(100)
                                ->helperText('Boş bırakılırsa “Detayları görüntüle” yazılır.'),
                        ]),
                    ]),
                    Section::make('Yayın ve sıralama')->icon(Heroicon::OutlinedAdjustmentsHorizontal)->columnSpan(1)->schema([
                        Toggle::make('is_active')->label('Ana sayfada yayımla')->default(false),
                        TextInput::make('sort_order')->label('Sıra')->integer()->minValue(0)->maxValue(2147483647)->default(0)->required()
                            ->helperText('En düşük sıra önce gösterilir. Ana sayfada ilk 6 yayındaki duyuru görünür.'),
                    ]),
                ]),
            ]);
    }
}
