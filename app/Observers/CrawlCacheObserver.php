<?php

namespace App\Observers;

use App\Services\Seo\CrawlCacheService;
use Illuminate\Database\Eloquent\Model;

final class CrawlCacheObserver
{
    public function saved(Model $record): void
    {
        app(CrawlCacheService::class)->invalidate(1 + ((int) $record->getKey() % 16));
    }

    public function deleted(Model $record): void
    {
        app(CrawlCacheService::class)->invalidate(1 + ((int) $record->getKey() % 16));
    }

    public function restored(Model $record): void
    {
        app(CrawlCacheService::class)->invalidate(1 + ((int) $record->getKey() % 16));
    }
}
