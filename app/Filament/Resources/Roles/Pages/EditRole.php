<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\Permission;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['permission_groups'] = $this->getRecord()->permissions()
            ->where('guard_name', 'web')->get()
            ->groupBy(fn (Permission $permission): string => RoleResource::permissionCategory($permission->name))
            ->map(fn (Collection $permissions): array => $permissions->modelKeys())->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return RoleResource::saveRole($data, $record);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Rol güncellendi';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
