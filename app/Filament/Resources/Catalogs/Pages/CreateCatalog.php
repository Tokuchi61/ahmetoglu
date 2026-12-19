<?php

namespace App\Filament\Resources\Catalogs\Pages;

use App\Filament\Resources\Catalogs\CatalogResource;
use App\Models\Catalog;
use App\Services\CatalogService;
use Filament\Resources\Pages\CreateRecord;

class CreateCatalog extends CreateRecord
{
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        app(CatalogService::class)->validate(new Catalog($data));

        return $data;
    }

    protected static string $resource = CatalogResource::class;
}
