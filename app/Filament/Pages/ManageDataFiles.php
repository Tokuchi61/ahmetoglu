<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\DataBackupService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnitEnum;

class ManageDataFiles extends Page
{
    protected static ?string $title = 'Yedekler ve Veri Dosyaları';

    protected static ?string $slug = 'data-files';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected string $view = 'filament.pages.manage-data-files';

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
        ];
    }

    /** @return array<string, list<string>> */
    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        $disk = Storage::disk('local');
        $groups = [
            'Yedekler' => ['backup', ['zip']],
            'İçe Aktarma Dosyaları' => ['import', ['xlsx', 'csv']],
            'Dışa Aktarma Dosyaları' => ['export', ['xlsx', 'csv']],
        ];

        return ['fileGroups' => collect($groups)->map(function (array $group) use ($disk): array {
            [$directory, $extensions] = $group;

            return collect($disk->files($directory))
                ->filter(fn (string $path): bool => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true))
                ->map(basename(...))
                ->sortDesc()
                ->values()
                ->all();
        })->all()];
    }
}
