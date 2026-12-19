<?php

namespace App\Filament\Pages;

use App\Models\ProductTransfer;
use App\Models\User;
use App\Services\DataBackupService;
use App\Services\ProductImportPipeline;
use App\Services\ProductTransferService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;
use UnitEnum;

class ManageDataFiles extends Page implements HasTable
{
    use InteractsWithTable;

    private const TABS = [
        'backup' => ['Yedekleme', Heroicon::OutlinedArchiveBox, 'backupForm', 'Yedekler'],
        'import' => ['İçe Aktarma', Heroicon::OutlinedArrowUpTray, 'importForm', 'İçe Aktarma Dosyaları'],
        'export' => ['Dışa Aktarma', Heroicon::OutlinedArrowDownTray, 'exportForm', 'Dışa Aktarma Dosyaları'],
    ];

    protected static ?string $title = 'Yedekler ve Veri Dosyaları';

    protected static ?string $slug = 'data-files';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    #[Url(as: 'sekme')]
    public string $activeTab = 'backup';

    public array $backupData = [];

    public array $importData = [];

    public array $exportData = [];

    #[Locked]
    public array $selectedTransfers = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->trashed() && $user->hasRole(User::SUPER_ADMIN, 'web');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->activeTab = $this->currentTab();
        $this->backupForm->fill();
        $this->importForm->fill();
        $this->exportForm->fill();
    }

    public function updatedActiveTab(): void
    {
        $this->activeTab = $this->currentTab();
        $this->resetTable();
        $this->resetPage('transferErrors');
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        abort_unless(static::canAccess(), 403);

        return $schema->components([
            Tabs::make('Veri işlemleri')->livewireProperty('activeTab')->columnSpanFull()
                ->tabs(collect(self::TABS)
                    ->map(fn (array $tab, string $key): Tab => Tab::make($tab[0])->icon($tab[1])
                        ->schema(fn (): array => $this->currentTab() === $key ? $this->tabContent($key, $tab[2]) : []))
                    ->all()),
        ]);
    }

    private function tabContent(string $tab, string $form): array
    {
        $form = EmbeddedSchema::make($form);
        $files = EmbeddedTable::make()->columnSpanFull();
        if ($tab === 'backup') {
            return [$form, $files];
        }

        return [
            Grid::make(['default' => 1, 'lg' => 2])->columnSpanFull()->schema([
                $form,
                Section::make('Aktarım durumu')->icon(Heroicon::OutlinedQueueList)
                    ->schema([
                        View::make('filament.pages.product-transfer-status')
                            ->viewData(fn (): array => $this->transferViewData()),
                    ]),
            ]),
            $files,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(self::TABS[$this->currentTab()][3])
            ->records(function (ProductTransferService $transfers): array {
                abort_unless(static::canAccess(), 403);
                $tab = $this->currentTab();
                $files = $transfers->files($tab);
                $downloadable = $tab === 'export'
                    ? ProductTransfer::query()->where('direction', 'export')->where('status', 'completed')
                        ->whereIn('filename', array_keys($files))->pluck('filename')->flip()->all()
                    : [];

                return array_map(fn (string $file): array => [
                    'filename' => $file,
                    'format' => strtoupper(pathinfo($file, PATHINFO_EXTENSION)),
                    'downloadable' => isset($downloadable[$file]),
                ], $files);
            })
            ->columns([
                TextColumn::make('filename')->label('Dosya adı')->icon(Heroicon::OutlinedDocument)
                    ->wrap()->limit(70)->tooltip(fn (array $record): string => $record['filename']),
                TextColumn::make('format')->label('Biçim')->badge()->color('gray'),
            ])
            ->recordActions([
                Action::make('download')->label('İndir')->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (array $record): bool => $record['downloadable'])
                    ->url(fn (array $record): string => route('admin.data-files.export', $record['filename'])),
            ])
            ->stackedOnMobile()
            ->paginated(false)
            ->emptyStateHeading('Bu klasörde henüz dosya yok.')
            ->emptyStateIcon(Heroicon::OutlinedFolderOpen);
    }

    public function backupForm(Schema $schema): Schema
    {
        return $this->operationForm($schema->statePath('backupData'), 'Yedek oluştur', 'createBackup', Heroicon::OutlinedArchiveBoxArrowDown, [
            TextInput::make('name')->label('Yedek adı')->default('Ahmetoğlu')->required()->maxLength(60),
            CheckboxList::make('scopes')->label('Yedek içeriği')
                ->options(DataBackupService::SCOPES)
                ->bulkToggleable()
                ->required(),
        ], 'ZIP arşivine eklenecek içerikleri seçin.');
    }

    public function importForm(Schema $schema): Schema
    {
        return $this->operationForm($schema->statePath('importData'), 'İçe aktarma başlat', 'startImport', Heroicon::OutlinedArrowUpTray, [
            Select::make('source')->label('Dosya kaynağı')->required()->default('upload')->live()
                ->options(['upload' => 'Dosya yükle', 'folder' => 'İçe aktarma klasöründen seç']),
            FileUpload::make('upload')->label('Excel veya CSV dosyası')
                ->storeFiles(false)
                ->rules(['extensions:xlsx,csv'])
                ->maxSize(ProductTransferService::MAX_FILE_KILOBYTES)
                ->helperText('En fazla 10 MB ve 5.000 ürün satırı.')
                ->required(fn (Get $get): bool => $get('source') === 'upload')
                ->visible(fn (Get $get): bool => $get('source') === 'upload'),
            Select::make('file')->label('İçe aktarma dosyası')->searchable()
                ->options(fn (ProductTransferService $transfers): array => $transfers->files('import'))
                ->required(fn (Get $get): bool => $get('source') === 'folder')
                ->visible(fn (Get $get): bool => $get('source') === 'folder'),
        ], 'product_code ve name zorunludur. Dışa aktarılan UUID sütunlarını koruyun. Yeni görseller incoming/ürün-UUID/ klasöründen eklenir.');
    }

    public function exportForm(Schema $schema): Schema
    {
        return $this->operationForm($schema->statePath('exportData'), 'Dışa aktarma başlat', 'startExport', Heroicon::OutlinedArrowDownTray, [
            Select::make('format')->label('Dosya biçimi')->options(ProductTransferService::FORMATS)->required()->default('xlsx'),
            TextInput::make('limit')->label('En fazla ürün')->integer()->minValue(1)
                ->maxValue(ProductTransfer::MAX_ROWS)->required()->default(ProductTransfer::MAX_ROWS),
            TextInput::make('after_product_id')->label('Bu ürün kimliğinden sonra başla')
                ->integer()->minValue(0)->default(0)
                ->helperText('İlk dosya için 0 bırakın. Sonraki dosya için önceki aktarımın son ürün kimliğini girin.'),
        ], 'Ürün dosyasının biçimini ve aktarılacak kayıt sayısını seçin.');
    }

    private function operationForm(Schema $schema, string $label, string $submit, Heroicon $icon, array $fields, string $description): Schema
    {
        return $schema->components([
            Form::make([
                Section::make($label)->icon($icon)->description($description)->schema($fields)
                    ->footerActions([Action::make($submit)->label($label)->icon($icon)->submit($submit)]),
            ])->livewireSubmitHandler($submit),
        ]);
    }

    public function createBackup(DataBackupService $backup): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->backupForm->getState();

        try {
            $filename = $backup->create($data['scopes'], $data['name']);
        } catch (ValidationException $exception) {
            $this->addError('backupData.scopes', $exception->validator->errors()->first());

            return;
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title('Yedek oluşturulamadı')
                ->body('Seçilen dosyaları ve SQL dökümü için veritabanı aracının kurulumunu kontrol edin.')
                ->danger()->send();

            return;
        }

        Notification::make()->title('Yedek oluşturuldu')->body($filename)->success()->send();
    }

    public function startImport(ProductTransferService $transfers): void
    {
        $user = $this->authorizeTransfer();
        $data = $this->importForm->getState();
        $fromUpload = $data['source'] === 'upload';
        $upload = $data['upload'] ?? null;
        if ($fromUpload && ! $upload instanceof TemporaryUploadedFile) {
            $this->addError('importData.upload', 'Geçerli bir ürün dosyası yükleyin.');

            return;
        }

        try {
            $transfer = $transfers->queueImport($user, $fromUpload ? $upload : null, $fromUpload ? null : $data['file']);
        } catch (ValidationException $exception) {
            $this->addError($fromUpload ? 'importData.upload' : 'importData.file', $exception->validator->errors()->first());

            return;
        }

        $this->importForm->fill(['source' => $data['source']]);
        $this->showQueuedTransfer($transfer);
    }

    public function startExport(ProductTransferService $transfers): void
    {
        $user = $this->authorizeTransfer();
        $data = $this->exportForm->getState();
        $transfer = $transfers->queueExport(
            $user,
            $data['format'],
            (int) $data['limit'],
            (int) ($data['after_product_id'] ?? 0),
        );
        $this->showQueuedTransfer($transfer);
    }

    public function resumeImport(int $id): void
    {
        $this->authorizeTransfer();
        $transfer = ProductTransfer::query()->where('direction', 'import')->whereKey($id)->firstOrFail();
        try {
            app(ProductImportPipeline::class)->resume($transfer);
        } catch (LockTimeoutException) {
            Notification::make()->title('Devam eden yedekleme veya import parçası bitince yeniden deneyin.')->warning()->send();

            return;
        }
        $this->showQueuedTransfer($transfer);
    }

    public function inspectTransfer(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $direction = $this->currentTab();
        abort_unless(ProductTransfer::query()->where('direction', $direction)->whereKey($id)->exists(), 404);

        $this->selectedTransfers[$direction] = $id;
        $this->resetPage('transferErrors');
    }

    private function transferViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        $tab = $this->currentTab();
        $query = ProductTransfer::query()->where('direction', $tab)->latest('id');
        $history = (clone $query)->limit(20)->get(['id', 'filename', 'created_at']);
        $selected = $this->selectedTransfers[$tab] ?? $history->first()?->id;
        $transfer = $selected ? $query->whereKey($selected)->first() : null;
        $errors = array_merge($transfer?->row_errors ?? [], $transfer?->media_errors ?? []);
        $pageCount = max(1, (int) ceil(count($errors) / 25));
        $page = max(1, min($this->getPage('transferErrors'), $pageCount));

        return [
            'tab' => $tab,
            'history' => $history,
            'transfer' => $transfer,
            'errors' => new LengthAwarePaginator(array_slice($errors, ($page - 1) * 25, 25), count($errors), 25, $page, ['pageName' => 'transferErrors']),
            'canDownload' => $tab === 'export' && $transfer?->status === 'completed'
                && app(ProductTransferService::class)->privateFile('export', $transfer->filename) !== null,
        ];
    }

    private function currentTab(): string
    {
        return array_key_exists($this->activeTab, self::TABS) ? $this->activeTab : 'backup';
    }

    private function authorizeTransfer(): User
    {
        abort_unless(static::canAccess(), 403);

        return auth()->user();
    }

    private function showQueuedTransfer(ProductTransfer $transfer): void
    {
        $this->selectedTransfers[$transfer->direction] = $transfer->id;
        $this->resetPage('transferErrors');
        Notification::make()->title('Ürün aktarımı kuyruğa alındı.')->success()->send();
    }
}
