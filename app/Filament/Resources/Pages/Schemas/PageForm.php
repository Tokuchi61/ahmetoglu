<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

final class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Sayfa bilgileri')->description('Başlığı, kalıcı bağlantıyı ve yayın durumunu yönetin.')
                ->columns(2)->schema([
                    TextInput::make('title')->label('Başlık')->validationAttribute('başlık')->required()->maxLength(255)->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, Set $set, Get $get, string $operation): void {
                            if ($operation === 'create' && blank($get('slug'))) {
                                $set('slug', Str::slug($state ?? ''));
                            }
                        }),
                    TextInput::make('slug')->label('Kalıcı bağlantı')->validationAttribute('kalıcı bağlantı')
                        ->helperText('/sayfa/ornek-sayfa biçiminde yayımlanır. Silinen sayfaların bağlantıları da benzersiz kalır.')
                        ->required()->maxLength(180)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
                    Toggle::make('is_active')->label('Yayında')->helperText('Yalnızca yayındaki sayfalar ziyaretçilere açılır.')->default(false),
                    Toggle::make('show_in_menu')->label('Menüde göster')->helperText('Sayfa yayındaysa üst menüde ve kurumsal sayfa bağlantılarında gösterilir.')->default(false),
                    Toggle::make('show_in_footer')->label('Footer’da göster')->helperText('Sayfa yayındaysa alt bölümdeki hızlı bağlantılarda gösterilir.')->default(false),
                ]),
            Section::make('Sayfa içeriği')->description('Metin ve bağlantılar ekleyin. Güvenli olmayan HTML otomatik temizlenir.')
                ->schema([
                    RichEditor::make('content')->label('İçerik')->validationAttribute('içerik')->required()->maxLength(100000)->fileAttachments(false)
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'strike', 'link'],
                            ['h2', 'h3', 'bulletList', 'orderedList', 'blockquote'],
                            ['undo', 'redo'],
                        ]),
                ]),
            Section::make('Arama motoru bilgileri')->columns(2)->schema([
                TextInput::make('meta_title')->label('SEO başlığı')->maxLength(160),
                Textarea::make('meta_description')->label('SEO açıklaması')->maxLength(320)->rows(3),
            ]),
        ]);
    }
}
