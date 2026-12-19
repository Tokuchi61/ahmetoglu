<?php

namespace App\Filament\Resources\Catalogs\Schemas;

use App\Models\Catalog;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

final class CatalogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Ad')->required()->maxLength(255),
            Textarea::make('description')->label('Açıklama')->maxLength(2000)->columnSpanFull(),

            Select::make('source')->label('PDF kaynağı')->options(['upload' => 'PDF yükle', 'folder' => 'PDF klasöründen seç', 'url' => 'Dış bağlantı'])->required()->default('upload')->live(),
            FileUpload::make('upload_path')->label('PDF dosyası')->disk('local')->directory('catalog-pdfs')->visibility('private')
                ->acceptedFileTypes(['application/pdf'])->rules(['mimes:pdf', 'extensions:pdf'])->maxSize(10240)->helperText('PDF, en fazla 10 MB.')
                ->preventFilePathTampering(allowFilePathUsing: fn (string $path, ?Catalog $record): bool => $record?->upload_path === $path)
                ->visible(fn (Get $get): bool => $get('source') === 'upload')->required(fn (Get $get): bool => $get('source') === 'upload'),
            Select::make('folder_path')->label('PDF klasöründeki dosya')->options(fn (): array => collect(Storage::disk('public')->files('pdf'))->filter(fn (string $path): bool => strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf')->mapWithKeys(fn (string $path): array => [$path => basename($path)])->all())->searchable()
                ->visible(fn (Get $get): bool => $get('source') === 'folder')->required(fn (Get $get): bool => $get('source') === 'folder'),
            TextInput::make('external_url')->label('PDF adresi')->url()->rules(['url:http,https'])->maxLength(2048)
                ->visible(fn (Get $get): bool => $get('source') === 'url')->required(fn (Get $get): bool => $get('source') === 'url'),

            Toggle::make('is_active')->label('Yayında')->default(true),
            TextInput::make('sort_order')->label('Sıra')->integer()->minValue(0)->maxValue(2147483647)->default(0)->required(),
        ]);
    }
}
