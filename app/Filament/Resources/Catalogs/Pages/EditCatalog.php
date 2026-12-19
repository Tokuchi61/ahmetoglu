<?php

namespace App\Filament\Resources\Catalogs\Pages;

use App\Filament\Resources\Catalogs\CatalogResource;
use App\Models\Catalog;
use App\Services\CatalogService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCatalog extends EditRecord
{
    protected function mutateFormDataBeforeSave(array $data): array
    {
        app(CatalogService::class)->validate(new Catalog($data));

        return $data;
    }

    protected static string $resource = CatalogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
