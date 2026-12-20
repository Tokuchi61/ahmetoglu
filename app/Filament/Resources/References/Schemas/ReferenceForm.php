<?php

namespace App\Filament\Resources\References\Schemas;

use App\Filament\Components\ManagedFileUpload as FileUpload;
use App\Models\Reference;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class ReferenceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['default' => 1, 'lg' => 2])->schema([
                    Section::make('Firma bilgileri')->columns(2)->schema([
                        TextInput::make('name')->label('Ad')->required()->maxLength(255),
                        Textarea::make('description')->label('Açıklama')->maxLength(2000)->columnSpanFull(),
                        TextInput::make('website')->label('Firma internet sitesi')->url()->rules(['url:http,https'])->maxLength(2048),
                    ]),
                    Section::make('Firma logosu')->columns(1)->schema([
                        FileUpload::make('logo')->label('Firma logosu')->disk('public')->directory('reference-logos')->visibility('public')
                            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->rules(['mimes:jpg,jpeg,png,webp', 'dimensions:max_width=4096,max_height=4096'])->maxSize(2048)
                            ->preventFilePathTampering(allowFilePathUsing: fn (string $path, ?Reference $record): bool => $record?->logo === $path),
                    ]),
                ]),
                Group::make()->columnSpan(1)->schema([
                    Section::make('Yayın ve sıralama')->schema([
                        Toggle::make('is_active')->label('Yayında')->default(true),
                        TextInput::make('sort_order')->label('Sıra')->integer()->minValue(0)->maxValue(2147483647)->default(0)->required(),
                        Toggle::make('show_on_home')->label('Ana sayfada göster')->default(false)->helperText('Yalnızca yayındaki referanslar ana sayfada görünür.'),
                    ]),
                ]),
            ]),
        ]);
    }
}
