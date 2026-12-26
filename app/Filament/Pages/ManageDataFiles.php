<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\BackupHistory;
use App\Services\DataBackupService;
use App\Services\DataFileBrowser;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Throwable;
use UnitEnum;

class ManageDataFiles extends Page implements HasTable
{
    use InteractsWithTable;

    private const BACKUP_MODES = ['full' => 'Tam yedek (veritabanı ve tüm içerik)', 'project' => 'Proje dosyaları', 'database' => 'Veritabanı', 'image_folder' => 'Images klasöründeki tüm resimler'];

    protected static ?string $title = 'Yedekler';

    protected static ?string $slug = 'data-files';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    public array $backupData = [];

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
        $this->backupForm->fill();
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        abort_unless(static::canAccess(), 403);

        return $schema->components([
            EmbeddedSchema::make('backupForm'),
            Section::make('Yedekleme işleyicisi')->schema($this->cronEntries()),
            EmbeddedTable::make()->columnSpanFull(),
        ]);
    }

    private function cronEntries(): array
    {
        $queues = ['manual-backups'];
        $php = PHP_OS_FAMILY === 'Windows' ? PHP_BINARY : '/usr/local/bin/php';
        $quotePath = static fn (string $path): string => PHP_OS_FAMILY === 'Windows'
            ? '"'.str_replace(['"', '%', '!'], ' ', $path).'"'
            : "'".str_replace("'", "'\"'\"'", $path)."'";
        $entries = [];
        foreach ($queues as $queue) {
            $timeout = 900;
            $tries = 0;
            $logFile = storage_path('logs/backup-cron.log');
            $command = $quotePath($php).' '.$quotePath(base_path('artisan'))
                .' queue:work '.$queue.' --queue='.$queue
                .' --stop-when-empty --max-time=25 --timeout='.$timeout.' --memory=224 --tries='.$tries
                .' --no-interaction --verbose >> '.$quotePath($logFile).' 2>&1';
            $label = 'Yedekleme işleyicisi';
            $note = 'Bu işleyici yalnızca panelden istenen yedeklemeler içindir. Yerelden katalog yayını için gerekmez. PHP yolunu hosting hesabınıza göre düzenleyin.';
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
            ->heading('Yedekler')
            ->poll('5s')
            ->records(function (DataFileBrowser $files): array {
                abort_unless(static::canAccess(), 403);

                return $files->records('backup');
            })
            ->columns([
                TextColumn::make('filename')->label('Dosya adı')->icon(Heroicon::OutlinedDocument)
                    ->wrap()->limit(70)->tooltip(fn (array $record): string => $record['filename']),
                TextColumn::make('format')->label('Biçim')->badge()->color('gray'),
                TextColumn::make('status')->label('Durum')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Doğrulandı' => 'success',
                        'Başarısız', 'Kesildi', 'Dosya eksik veya boyutu farklı' => 'danger',
                        'Bekliyor', 'Çalışıyor' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('requested_at')->label('İstek zamanı')->dateTime('d.m.Y H:i:s', 'Europe/Istanbul')
                    ->placeholder('—'),
                TextColumn::make('finished_at')->label('Bitiş zamanı')->dateTime('d.m.Y H:i:s', 'Europe/Istanbul')
                    ->placeholder('—'),
                TextColumn::make('bytes')->label('Boyut')->formatStateUsing(fn (int $state): string => Number::fileSize($state))
                    ->placeholder('—'),
                TextColumn::make('message')->label('İşlem kaydı')->limit(55)
                    ->tooltip(fn (array $record): ?string => $record['details'] ?? null)
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('cancelBackup')->label('İptal et')->color('warning')->requiresConfirmation()
                    ->visible(fn (array $record): bool => $record['cancellable'] ?? false)
                    ->modalDescription('Yedekleme ilk güvenli aşamada durdurulacak.')
                    ->action(function (array $record): void {
                        $this->authorizeBackup();
                        app(BackupHistory::class)->cancel($record['filename']);
                        $this->flushCachedTableRecords();
                        Notification::make()->title('İptal isteği kaydedildi.')->success()->send();
                    }),
                Action::make('download')->label('İndir')->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (array $record): bool => $record['downloadable'])
                    ->url(fn (array $record): string => route(
                        'admin.data-files.backup',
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
            $filename = $backup->queue($this->authorizeBackup(), $scopes, $data['name']);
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

    private function deleteDataFile(string $filename): void
    {
        $this->authorizeBackup();
        try {
            app(DataFileBrowser::class)->deleteFile('backup', $filename);
            $this->flushCachedTableRecords();
            Notification::make()->title('Dosya silindi.')->success()->send();
        } catch (\RuntimeException $error) {
            Notification::make()->title('Dosya silinemedi.')->body($error->getMessage())->danger()->send();
        }
    }

    private function authorizeBackup(): User
    {
        abort_unless(static::canAccess(), 403);

        return auth()->user();
    }
}
