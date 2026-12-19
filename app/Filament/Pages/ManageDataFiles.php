<?php

namespace App\Filament\Pages;

use App\Models\ProductTransfer;
use App\Models\User;
use App\Services\DataBackupService;
use App\Services\ProductTransferService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;
use UnitEnum;

class ManageDataFiles extends Page
{
    private const TABS = ['backup' => 'Yedekleme', 'import' => 'İçe Aktarma', 'export' => 'Dışa Aktarma'];

    protected static ?string $title = 'Yedekler ve Veri Dosyaları';

    protected static ?string $slug = 'data-files';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected string $view = 'filament.pages.manage-data-files';

    #[Url(as: 'sekme')]
    public string $activeTab = 'backup';

    #[Locked]
    public array $selectedTransfers = [];

    #[Locked]
    public array $errorPages = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->trashed() && $user->hasRole(User::SUPER_ADMIN, 'web');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createBackup')
                ->label('Yedek oluştur')
                ->visible(fn (): bool => $this->currentTab() === 'backup')
                ->schema([
                    TextInput::make('name')->label('Yedek adı')->default('Ahmetoğlu')->required()->maxLength(60),
                    CheckboxList::make('scopes')->label('Yedek içeriği')
                        ->options(DataBackupService::SCOPES)
                        ->bulkToggleable()
                        ->required(),
                ])
                ->action(function (array $data, DataBackupService $backup): void {
                    abort_unless(static::canAccess(), 403);

                    try {
                        $filename = $backup->create($data['scopes'], $data['name']);
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Yedek oluşturulamadı')->body($exception->validator->errors()->first())->danger()->send();

                        return;
                    } catch (Throwable $exception) {
                        report($exception);
                        Notification::make()->title('Yedek oluşturulamadı')
                            ->body('Seçilen dosyaları ve SQL dökümü için veritabanı aracının kurulumunu kontrol edin.')
                            ->danger()->send();

                        return;
                    }

                    Notification::make()->title('Yedek oluşturuldu')->body($filename)->success()->send();
                }),
            Action::make('startImport')
                ->label('İçe aktarma başlat')
                ->visible(fn (): bool => $this->currentTab() === 'import')
                ->schema([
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
                ])
                ->action(function (array $data, ProductTransferService $transfers): void {
                    $user = $this->authorizeTransfer();
                    $upload = $data['upload'] ?? null;
                    if ($data['source'] === 'upload' && ! $upload instanceof TemporaryUploadedFile) {
                        Notification::make()->title('Geçerli bir ürün dosyası yükleyin.')->danger()->send();

                        return;
                    }

                    try {
                        $transfer = $transfers->queueImport(
                            $user,
                            $data['source'] === 'upload' ? $upload : null,
                            $data['source'] === 'folder' ? $data['file'] : null,
                        );
                    } catch (ValidationException $exception) {
                        Notification::make()->title($exception->validator->errors()->first())->danger()->send();

                        return;
                    }

                    $this->showQueuedTransfer($transfer);
                }),
            Action::make('startExport')
                ->label('Dışa aktarma başlat')
                ->visible(fn (): bool => $this->currentTab() === 'export')
                ->schema([
                    Select::make('format')->label('Dosya biçimi')->options(ProductTransferService::FORMATS)->required()->default('xlsx'),
                    TextInput::make('limit')->label('En fazla ürün')->integer()->minValue(1)
                        ->maxValue(ProductTransfer::MAX_ROWS)->required()->default(ProductTransfer::MAX_ROWS),
                    TextInput::make('after_product_id')->label('Bu ürün kimliğinden sonra başla')
                        ->integer()->minValue(0)->default(0)
                        ->helperText('İlk dosya için 0 bırakın. Sonraki dosya için önceki aktarımın son ürün kimliğini girin.'),
                ])
                ->action(function (array $data, ProductTransferService $transfers): void {
                    $transfer = $transfers->queueExport(
                        $this->authorizeTransfer(),
                        $data['format'],
                        (int) $data['limit'],
                        (int) ($data['after_product_id'] ?? 0),
                    );
                    $this->showQueuedTransfer($transfer);
                }),
        ];
    }

    public function inspectTransfer(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $direction = $this->currentTab();
        abort_unless(ProductTransfer::query()->where('direction', $direction)->whereKey($id)->exists(), 404);

        $this->selectedTransfers[$direction] = $id;
        $this->errorPages[$direction] = 1;
    }

    public function showErrorPage(int $page): void
    {
        abort_unless(static::canAccess(), 403);
        $this->errorPages[$this->currentTab()] = max(1, min(200, $page));
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        $tab = $this->currentTab();
        $data = [
            'tabs' => self::TABS,
            'tab' => $tab,
            'files' => app(ProductTransferService::class)->files($tab),
        ];
        if ($tab === 'backup') {
            return $data;
        }

        $query = ProductTransfer::query()->where('direction', $tab)->latest('id');
        $history = (clone $query)->limit(20)->get(['id', 'filename', 'created_at']);
        $selected = $this->selectedTransfers[$tab] ?? $history->first()?->id;
        $transfer = $selected ? $query->whereKey($selected)->first() : null;
        $errors = $transfer?->row_errors ?? [];
        $pageCount = max(1, (int) ceil(count($errors) / 25));
        $page = min($this->errorPages[$tab] ?? 1, $pageCount);

        return $data + [
            'history' => $history,
            'transfer' => $transfer,
            'errors' => array_slice($errors, ($page - 1) * 25, 25),
            'errorCount' => count($errors),
            'errorPage' => $page,
            'errorPageCount' => $pageCount,
            'downloadableFiles' => $tab === 'export'
                ? ProductTransfer::query()->where('direction', 'export')->where('status', 'completed')
                    ->whereIn('filename', array_keys($data['files']))->pluck('filename')->flip()->all()
                : [],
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
        $this->errorPages[$transfer->direction] = 1;
        Notification::make()->title('Ürün aktarımı kuyruğa alındı.')->success()->send();
    }
}
