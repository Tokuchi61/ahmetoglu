<?php

namespace App\Filament\Pages;

use App\Models\ProductTransfer;
use App\Models\User;
use App\Services\BackupHistory;
use App\Services\DataBackupService;
use App\Services\DataFileBrowser;
use App\Services\ProductImportPipeline;
use App\Services\ProductTransferService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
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
use Illuminate\Support\Number;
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

    private const PRODUCT_MODES = ['products' => 'Ürünler', 'products_media' => 'Ürünler ve medya bilgileri', 'categories' => 'Kategoriler', 'settings' => 'Site ayarları'];

    private const TRANSFER_SCOPES = ['products' => ['products'], 'products_media' => ['products', 'media'], 'categories' => ['categories'], 'settings' => ['settings']];

    private const BACKUP_MODES = ['full' => 'Tam yedek (veritabanı ve tüm içerik)', 'project' => 'Proje dosyaları', 'database' => 'Veritabanı', 'image_folder' => 'Images klasöründeki tüm resimler'];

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

    #[Locked]
    public bool $backupRequested = false;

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
        $cron = Section::make('Cron komutları')
            ->description('Komutu kopyalayıp hosting panelindeki cron komut alanına yapıştırın. Çalışma sıklığını hosting hesabınızın izin verdiği aralığa ayarlayın.')
            ->schema($this->cronEntries($tab))->columnSpanFull();
        if ($tab === 'backup') {
            return [$form, $cron, $files];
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
            $cron,
            $files,
        ];
    }

    private function cronEntries(string $tab): array
    {
        $queues = $tab === 'backup' ? ['manual-backups'] : ['product-transfers'];
        if ($tab === 'import') {
            $queues[] = 'product-media';
        }
        $php = PHP_OS_FAMILY === 'Windows' ? PHP_BINARY : '/usr/local/bin/php';
        $quotePath = static fn (string $path): string => PHP_OS_FAMILY === 'Windows'
            ? '"'.str_replace(['"', '%', '!'], ' ', $path).'"'
            : "'".str_replace("'", "'\"'\"'", $path)."'";
        $entries = [];
        foreach ($queues as $queue) {
            $timeout = $queue === 'manual-backups' ? 900 : 120;
            $tries = $queue === 'manual-backups' ? 0 : 3;
            $logFile = storage_path('logs/'.($queue === 'product-media' ? 'product-media' : $tab).'-cron.log');
            $command = $quotePath($php).' '.$quotePath(base_path('artisan'))
                .' queue:work '.$queue.' --queue='.$queue
                .' --stop-when-empty --max-time=25 --timeout='.$timeout.' --memory=224 --tries='.$tries
                .' --no-interaction --verbose >> '.$quotePath($logFile).' 2>&1';
            $label = match ($queue) {
                'manual-backups' => 'Yedekleme işleyicisi',
                'product-media' => 'Görsel dönüşüm işleyicisi',
                default => 'İçe ve dışa aktarma işleyicisi',
            };
            $note = $queue === 'product-media'
                    ? 'Yalnızca görsel dönüşümü gerektiren işler için ekleyin. PHP yolu hosting hesabınızda farklıysa komutun başını değiştirin.'
                    : 'PHP yolu /usr/local/bin/php olarak hazırlanır. Hosting hesabınız farklı bir yol veriyorsa komutun başını değiştirin. Sonuçlar storage/logs klasörüne yazılır.';
            $note .= ' Log dosyası: '.$logFile;
            $entries[] = View::make('filament.pages.cron-command')
                ->columnSpanFull()
                ->viewData(['command' => $command, 'label' => $label, 'note' => $note]);
        }

        return $entries;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(self::TABS[$this->currentTab()][3])
            ->poll($this->currentTab() === 'backup' ? '5s' : null)
            ->records(function (DataFileBrowser $files): array {
                abort_unless(static::canAccess(), 403);

                return $files->records($this->currentTab());
            })
            ->columns([
                TextColumn::make('filename')->label('Dosya adı')->icon(Heroicon::OutlinedDocument)
                    ->wrap()->limit(70)->tooltip(fn (array $record): string => $record['filename']),
                TextColumn::make('format')->label('Biçim')->badge()->color('gray'),
                TextColumn::make('status')->label('Durum')->badge()->visible($this->currentTab() === 'backup')
                    ->color(fn (string $state): string => match ($state) {
                        'Doğrulandı' => 'success',
                        'Başarısız', 'Kesildi', 'Dosya eksik veya boyutu farklı' => 'danger',
                        'Bekliyor', 'Çalışıyor' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('requested_at')->label('İstek zamanı')->dateTime('d.m.Y H:i:s', 'Europe/Istanbul')
                    ->visible($this->currentTab() === 'backup')->placeholder('—'),
                TextColumn::make('finished_at')->label('Bitiş zamanı')->dateTime('d.m.Y H:i:s', 'Europe/Istanbul')
                    ->visible($this->currentTab() === 'backup')->placeholder('—'),
                TextColumn::make('bytes')->label('Boyut')->formatStateUsing(fn (int $state): string => Number::fileSize($state))
                    ->visible($this->currentTab() === 'backup')->placeholder('—'),
                TextColumn::make('message')->label('İşlem kaydı')->limit(55)
                    ->tooltip(fn (array $record): ?string => $record['details'] ?? null)
                    ->visible($this->currentTab() === 'backup')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('cancelBackup')->label('İptal et')->color('warning')->requiresConfirmation()
                    ->visible(fn (array $record): bool => $record['cancellable'] ?? false)
                    ->modalDescription('Yedekleme ilk güvenli aşamada durdurulacak.')
                    ->action(function (array $record): void {
                        $this->authorizeTransfer();
                        app(BackupHistory::class)->cancel($record['filename']);
                        $this->flushCachedTableRecords();
                        Notification::make()->title('İptal isteği kaydedildi.')->success()->send();
                    }),
                Action::make('download')->label('İndir')->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (array $record): bool => $record['downloadable'])
                    ->url(fn (array $record): string => route(
                        $this->currentTab() === 'backup' ? 'admin.data-files.backup' : 'admin.data-files.export',
                        $record['filename'],
                    )),
                Action::make('deleteDataFile')->label('Sil')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->visible(fn (array $record): bool => $record['deletable'])
                    ->requiresConfirmation()
                    ->modalDescription('Seçilen dosya ve varsa yedek kaydı kalıcı olarak silinecek.')
                    ->action(fn (array $record) => $this->deleteDataFile($record['filename'])),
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
            ToggleButtons::make('mode')->label('Yedek türü')->options(self::BACKUP_MODES)->inline()
                ->default('full')
                ->required(),
        ], 'Proje dosyaları seçildiğinde public_html içeriği ve .env yedeklenir. Yedek arşivleri, geçici yedek klasörleri ve çalışma günlükleri kapsam dışında kalır. ZIP gizli bilgiler içerdiğinden güvenli saklayın.');
    }

    public function importForm(Schema $schema): Schema
    {
        return $this->operationForm($schema->statePath('importData'), 'İçe aktarma başlat', 'startImport', Heroicon::OutlinedArrowUpTray, [
            ToggleButtons::make('productMode')->label('Aktarılacak bölüm')->options(self::PRODUCT_MODES)->inline()
                ->default('products_media')->required(),
            Select::make('source')->label('Dosya kaynağı')->required()->default('upload')->live()
                ->options(['upload' => 'Excel veya CSV yükle', 'folder' => 'Klasörden Excel veya CSV seç']),
            FileUpload::make('upload')->label('Excel veya CSV dosyası')
                ->storeFiles(false)
                ->rules(['extensions:xlsx,csv'])
                ->maxSize(ProductTransferService::MAX_FILE_KILOBYTES)
                ->helperText('Bir Excel veya CSV dosyası seçin. Dosya en fazla 10 MB olabilir.')
                ->required(fn (Get $get): bool => $get('source') === 'upload')
                ->visible(fn (Get $get): bool => $get('source') === 'upload'),
            Select::make('file')->label('İçe aktarma dosyası')->searchable()
                ->options(fn (ProductTransferService $transfers): array => array_filter($transfers->files('import'), fn (string $file): bool => strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'zip'))
                ->required(fn (Get $get): bool => $get('source') === 'folder')
                ->visible(fn (Get $get): bool => $get('source') === 'folder'),
        ], 'ZIP indirdiyseniz açıp içindeki Excel veya CSV dosyalarından birini seçin. Görsel dosyalarını önce yedekten geri yükleyin.');
    }

    public function exportForm(Schema $schema): Schema
    {
        return $this->operationForm($schema->statePath('exportData'), 'Dışa aktarma başlat', 'startExport', Heroicon::OutlinedArrowDownTray, [
            ToggleButtons::make('format')->label('Dosya biçimi')->options([...ProductTransferService::FORMATS, 'zip' => 'ZIP (Excel + CSV)'])->inline()
                ->required()->default('xlsx'),
            ToggleButtons::make('productMode')->label('Aktarılacak bölüm')->options(self::PRODUCT_MODES)->inline()
                ->default('products')->required(),
        ], 'Seçili tablolar aktarılır. Görsel dosyaları Yedekleme sekmesinden taşınır.');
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
            $scopes = $data['mode'] === 'full' ? ['project', 'database'] : [$data['mode']];
            $filename = $backup->queue($this->authorizeTransfer(), $scopes, $data['name']);
        } catch (ValidationException $exception) {
            $this->addError('backupData.mode', $exception->validator->errors()->first());

            return;
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title('Yedek isteği oluşturulamadı')
                ->body('Yedek kuyruğunu ve özel depolama yazma izinlerini kontrol edin.')
                ->danger()->send();

            return;
        }

        $this->backupRequested = true;
        Notification::make()->title('Yedek kuyruğa alındı')->body($filename)->success()->send();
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
            $transfer = $transfers->queueImport($user, $fromUpload ? $upload : null, $fromUpload ? null : $data['file'], $data['productMode'] === 'products_media', self::TRANSFER_SCOPES[$data['productMode']]);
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
        $scopes = self::TRANSFER_SCOPES[$data['productMode']];
        try {
            $transfer = $transfers->queueCatalogExport($user, $data['format'], $scopes);
        } catch (ValidationException $exception) {
            $this->addError('exportData.format', $exception->validator->errors()->first());

            return;
        }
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

    public function resumeExport(int $id): void
    {
        $this->authorizeTransfer();
        $transfer = ProductTransfer::query()->where('direction', 'export')->whereKey($id)->firstOrFail();
        try {
            app(ProductTransferService::class)->resumeExport($transfer);
        } catch (LockTimeoutException) {
            Notification::make()->title('Çalışan dışa aktarma parçası bitince yeniden deneyin.')->warning()->send();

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

    public function deleteTransferAction(): Action
    {
        return Action::make('deleteTransfer')->label('Geçmiş kaydını sil')->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Aktarım kaydı ve bu işleme ait çıktı veya çalışma dosyaları kalıcı olarak silinecek.')
            ->action(function (array $arguments, DataFileBrowser $files): void {
                $this->authorizeTransfer();
                $direction = $this->currentTab();
                abort_unless(in_array($direction, ['import', 'export'], true), 404);
                try {
                    $files->deleteTransfer($direction, (int) $arguments['id']);
                    unset($this->selectedTransfers[$direction]);
                    $this->resetPage('transferErrors');
                    Notification::make()->title('Aktarım kaydı silindi.')->success()->send();
                } catch (\RuntimeException|LockTimeoutException $error) {
                    Notification::make()->title('Aktarım kaydı silinemedi.')->body($error->getMessage())->danger()->send();
                }
            });
    }

    public function cancelTransferAction(): Action
    {
        return Action::make('cancelTransfer')->label('İşlemi iptal et')->color('warning')->requiresConfirmation()
            ->modalDescription('Çalışan parça güvenli biçimde sonlandırılır. Daha önce kaydedilen ürünler korunur.')
            ->action(function (array $arguments): void {
                $this->authorizeTransfer();
                abort_unless(in_array($this->currentTab(), ['import', 'export'], true), 404);
                app(DataFileBrowser::class)->cancelTransfer($this->currentTab(), (int) $arguments['id']);
                Notification::make()->title('İptal isteği kaydedildi.')->success()->send();
            });
    }

    private function deleteDataFile(string $filename): void
    {
        $this->authorizeTransfer();
        try {
            app(DataFileBrowser::class)->deleteFile($this->currentTab(), $filename);
            $this->flushCachedTableRecords();
            Notification::make()->title('Dosya silindi.')->success()->send();
        } catch (\RuntimeException $error) {
            Notification::make()->title('Dosya silinemedi.')->body($error->getMessage())->danger()->send();
        }
    }

    private function transferViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        $tab = $this->currentTab();

        return app(DataFileBrowser::class)->history($tab, $this->selectedTransfers[$tab] ?? null, $this->getPage('transferErrors'));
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
        Notification::make()->title('Aktarım kuyruğa alındı.')->success()->send();
    }
}
