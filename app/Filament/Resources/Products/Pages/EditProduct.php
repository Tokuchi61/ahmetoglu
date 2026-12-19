<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['short_description'] = $this->getRecord()->getRawOriginal('short_description');

        $data['gallery_alt'] = $this->getRecord()->getMedia('gallery')->mapWithKeys(fn ($media): array => [$media->uuid => $media->getCustomProperty('alt')])->all();

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord()->unsetRelation('media');
        foreach ($record->getMedia('gallery') as $media) {
            $key = $media->uuid;
            if (array_key_exists($key, $this->data['gallery_alt'] ?? [])) {
                $alt = $this->data['gallery_alt'][$key];
                if ($media->getCustomProperty('alt') !== $alt) {
                    $media->setCustomProperty('alt', $alt)->save();
                }
            }
            $this->data['gallery_alt'][$key] = $media->getCustomProperty('alt');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
