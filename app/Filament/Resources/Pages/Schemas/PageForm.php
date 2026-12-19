<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Schemas\Seo\SeoFields;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

final class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make('Sayfa')->tabs([
                Tab::make('İçerik')->schema([
                    Grid::make(['default' => 1, 'lg' => 3])->schema([
                        Group::make()->columnSpan(['default' => 1, 'lg' => 2])->schema([
                            Section::make('Sayfa bilgileri')->description('Başlığı ve kalıcı bağlantıyı düzenleyin.')
                                ->columns(['default' => 1, 'sm' => 2])->schema([
                                    TextInput::make('title')->label('Başlık')->validationAttribute('başlık')->required()->maxLength(255)->live(onBlur: true)
                                        ->afterStateUpdated(function (?string $state, Set $set, Get $get, string $operation): void {
                                            if ($operation === 'create' && blank($get('slug'))) {
                                                $set('slug', Str::slug($state ?? ''));
                                            }
                                        }),
                                    TextInput::make('slug')->live(onBlur: true)->label('Kalıcı bağlantı')->validationAttribute('kalıcı bağlantı')
                                        ->helperText('/sayfa/ornek-sayfa biçiminde yayımlanır. Silinen sayfaların bağlantıları da benzersiz kalır.')
                                        ->required()->maxLength(180)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
                                ]),
                            Section::make('Sayfa içeriği')->description('Metin ve bağlantılar ekleyin. Güvenli olmayan HTML otomatik temizlenir.')
                                ->schema([
                                    RichEditor::make('content')->live(onBlur: true)->label('İçerik')->validationAttribute('içerik')->required()->maxLength(100000)->fileAttachments(false)
                                        ->toolbarButtons([
                                            ['bold', 'italic', 'underline', 'strike', 'link'],
                                            ['h2', 'h3', 'bulletList', 'orderedList', 'blockquote'],
                                            ['undo', 'redo'],
                                        ]),
                                ]),
                        ]),
                        Section::make('Yayın bilgileri')->columnSpan(1)->schema([
                            Toggle::make('is_active')->label('Yayında')->helperText('Yalnızca yayındaki sayfalar ziyaretçilere açılır.')->default(false),
                            Toggle::make('show_in_menu')->label('Menüde göster')->helperText('Sayfa yayındaysa üst menüde gösterilir.')->default(false),
                            Toggle::make('show_in_footer')->label('Alt bilgide göster')->helperText('Sayfa yayındaysa alt bölümdeki hızlı bağlantılarda gösterilir.')->default(false),
                        ]),
                    ]),
                ]),
                Tab::make('SEO ve Paylaşım')->schema(SeoFields::components('page')),
            ]),
        ]);
    }
}
