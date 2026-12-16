<?php

namespace App\Filament\Resources\Slides;

use App\Filament\Resources\Slides\Pages\CreateSlide;
use App\Filament\Resources\Slides\Pages\EditSlide;
use App\Filament\Resources\Slides\Pages\ListSlides;
use App\Models\Slide;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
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
use UnitEnum;

class SlideResource extends Resource
{
    protected static ?string $model = Slide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'İçerik Yönetimi';

    protected static ?string $modelLabel = 'Slayt';

    protected static ?string $pluralModelLabel = 'Ana Sayfa Slaytları';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Slayt içeriği')->columns(2)->schema([
                TextInput::make('eyebrow')->label('Üst metin')->maxLength(100),
                TextInput::make('title')->label('Başlık')->helperText('Boş bırakırsanız site sloganı kullanılır.')->maxLength(160),
                Textarea::make('description')->label('Açıklama')->rows(3)->maxLength(450)->columnSpanFull(),
                TextInput::make('sort_order')->label('Gösterim sırası')->integer()->minValue(0)->maxValue(999999)->required()->default(0)->helperText('Küçük sayılar önce gösterilir.'),
                Toggle::make('is_active')->label('Yayında')->default(true),
            ]),
            Section::make('Arka plan')->schema([
                SpatieMediaLibraryFileUpload::make('background')->label('Görsel')->collection('background')->disk('public')
                    ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
                    ->helperText('Yatay 16:9 görsel önerilir. JPG, PNG veya WebP, en fazla 5 MB. Görsel yüklenmezse elektrik panosu kullanılır.'),
                TextInput::make('image_alt')->label('Görsel açıklaması')->maxLength(255),
            ]),
            Section::make('İsteğe bağlı düğmeler')->description('Site içi yol (/urunler), bölüm (#iletisim) veya https:// ile başlayan adres girin.')->columns(2)->schema([
                ...self::buttonFields('primary', 'Birinci'),
                ...self::buttonFields('secondary', 'İkinci'),
            ]),
        ]);
    }

    /** @return list<TextInput> */
    private static function buttonFields(string $prefix, string $name): array
    {
        return [
            TextInput::make($prefix.'_label')->label($name.' düğme metni')->maxLength(50)->requiredWith($prefix.'_url')->validationMessages(['required_with' => 'Bağlantı için düğme metni girin.']),
            TextInput::make($prefix.'_url')->label($name.' düğme bağlantısı')->maxLength(1024)->requiredWith($prefix.'_label')
                ->regex('~^(?:/(?!/)|#[a-zA-Z]|https://[a-zA-Z0-9])[^\s\\\\]*$~D')
                ->validationMessages(['required_with' => 'Düğme bağlantısı girin.', 'regex' => 'Geçerli bir site içi yol, bölüm veya HTTPS adresi girin.']),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('id')->label('Kayıt no')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('title')->label('Başlık')->placeholder('Site sloganı')->searchable()->sortable()->toggleable(),
            TextColumn::make('sort_order')->label('Sıra')->sortable()->toggleable(),
            IconColumn::make('is_active')->label('Yayında')->boolean()->sortable()->toggleable(),
            TextColumn::make('created_at')->label('Oluşturulma tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('Güncellenme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(),
            TextColumn::make('deleted_at')->label('Silinme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters([
                TernaryFilter::make('is_active')->label('Yayın durumu')->placeholder('Tümü')->trueLabel('Yayında')->falseLabel('Pasif'),
                TrashedFilter::make()->label('Çöp kutusu')->placeholder('Silinmemiş kayıtlar')->trueLabel('Tüm kayıtlar')->falseLabel('Yalnızca silinen kayıtlar'),
            ])->recordActions([
                Action::make('view')->label('Görüntüle')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Slide $record): string => route('home').'#slayt-'.$record->id)->openUrlInNewTab()
                    ->visible(fn (Slide $record): bool => $record->is_active && ! $record->trashed() && Gate::allows('view', $record)),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make()->label('Geri yükle')->authorize(fn (Slide $record): bool => Gate::allows('restore', $record)),
                ForceDeleteAction::make()->label('Kalıcı sil')->authorize(fn (Slide $record): bool => Gate::allows('forceDelete', $record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSlides::route('/'),
            'create' => CreateSlide::route('/create'),
            'edit' => EditSlide::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
