<?php

namespace App\Filament\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class CatalogFields
{
    public static function slug(): TextInput
    {
        return TextInput::make('slug')->label('Kalıcı bağlantı')
            ->helperText('Boş bırakırsanız addan oluşturulur. Değişiklikten sonra eski adres yeni adrese yönlendirilir.')->required(fn (string $operation): bool => $operation === 'edit')
            ->maxLength(180)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true);
    }

    public static function sortOrder(): TextInput
    {
        return TextInput::make('sort_order')->label('Sıra')->integer()->minValue(0)->maxValue(2147483647)->default(0)->required();
    }

    public static function image(string $name, string $label, string $disk = 'product_images'): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($name)->label($label)->collection($name)->disk($disk)->visibility('public')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->rules(['image', 'dimensions:max_width=5000,max_height=5000'])
            ->validationMessages(['image' => 'Geçerli bir görsel yükleyin.', 'file' => 'Geçerli bir dosya yükleyin.', 'mimetypes' => 'Yalnızca JPEG, PNG veya WebP yükleyebilirsiniz.', 'max' => 'Görsel en fazla 5 MB olabilir.', 'dimensions' => 'Görsel en fazla 5000 × 5000 piksel olabilir.'])
            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::uuid().'.'.$file->guessExtension())
            ->helperText('JPEG, PNG veya WebP. Görsel başına en fazla 5 MB ve 5000 × 5000 piksel.')->columnSpanFull();
    }
}
