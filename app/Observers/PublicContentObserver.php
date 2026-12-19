<?php

namespace App\Observers;

use App\Models\Catalog;
use App\Models\Reference;
use App\Services\ManagedFileService;

final class PublicContentObserver
{
    public function updated(Catalog|Reference $record): void
    {
        foreach ($record instanceof Catalog ? ['upload_path', 'cover_path'] : ['logo'] as $field) {
            if ($record->wasChanged($field) && $record->getRawOriginal($field)) {
                app(ManagedFileService::class)->defer($field === 'upload_path' ? 'local' : 'public', $record->getRawOriginal($field));
            }
        }
    }

    public function deleted(Catalog|Reference $record): void
    {
        foreach ($record instanceof Catalog ? ['upload_path', 'cover_path'] : ['logo'] as $field) {
            if ($record->{$field}) {
                app(ManagedFileService::class)->defer($field === 'upload_path' ? 'local' : 'public', $record->{$field});
            }
        }
    }
}
