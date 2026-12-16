<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'İçerik Yönetimi';

    protected static ?string $modelLabel = 'Sayfa';

    protected static ?string $pluralModelLabel = 'Sayfalar';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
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

    public static function table(Table $table): Table
    {
        return $table->defaultSort('title')->columns([
            TextColumn::make('id')->label('Kayıt no')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('title')->label('Başlık')->searchable()->sortable()->toggleable(),
            TextColumn::make('slug')->label('Kalıcı bağlantı')->searchable()->sortable()->toggleable(),
            IconColumn::make('is_active')->label('Yayında')->boolean()->sortable()->toggleable(),
            IconColumn::make('show_in_menu')->label('Menüde')->boolean()->sortable()->toggleable(),
            IconColumn::make('show_in_footer')->label('Footer’da')->boolean()->sortable()->toggleable(),
            TextColumn::make('created_at')->label('Oluşturulma tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('Güncellenme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(),
            TextColumn::make('deleted_at')->label('Silinme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters([
                TernaryFilter::make('is_active')->label('Yayın durumu')->placeholder('Tümü')->trueLabel('Yayında')->falseLabel('Pasif'),
                TernaryFilter::make('show_in_menu')->label('Menü görünürlüğü')->placeholder('Tümü')->trueLabel('Menüde gösterilenler')->falseLabel('Menüde gizlenenler'),
                TernaryFilter::make('show_in_footer')->label('Footer görünürlüğü')->placeholder('Tümü')->trueLabel('Footer’da gösterilenler')->falseLabel('Footer’da gizlenenler'),
                TrashedFilter::make()->label('Çöp kutusu')->placeholder('Silinmemiş kayıtlar')->trueLabel('Tüm kayıtlar')->falseLabel('Yalnızca silinen kayıtlar'),
            ])->recordActions([
                Action::make('view')->label('Görüntüle')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Page $record): string => route('pages.show', $record->slug))->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => $record->is_active && ! $record->trashed() && Gate::allows('view', $record)),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make()->label('Geri yükle')->authorize(fn (Page $record): bool => Gate::allows('restore', $record)),
                ForceDeleteAction::make()->label('Kalıcı sil')->authorize(fn (Page $record): bool => Gate::allows('forceDelete', $record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
