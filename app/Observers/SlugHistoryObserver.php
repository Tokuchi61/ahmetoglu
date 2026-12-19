<?php

namespace App\Observers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

final class SlugHistoryObserver
{
    public function updated(Product|Category|Page $record): void
    {
        if (! $record->wasChanged('slug') || blank($record->getRawOriginal('slug'))) {
            return;
        }
        DB::table('slug_histories')->upsert([[
            'kind' => strtolower(class_basename($record)), 'slug' => $record->getRawOriginal('slug'),
            'record_id' => $record->getKey(), 'created_at' => now(), 'updated_at' => now(),
        ]], ['kind', 'slug'], ['record_id', 'updated_at']);
    }

    public function forceDeleted(Product|Category|Page $record): void
    {
        DB::table('slug_histories')->where('kind', strtolower(class_basename($record)))->where('record_id', $record->getKey())->delete();
    }
}
