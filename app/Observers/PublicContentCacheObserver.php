<?php

namespace App\Observers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductTotalCache;
use App\Services\Seo\CrawlCacheService;
use Illuminate\Database\Eloquent\Model;

final class PublicContentCacheObserver
{
    public function saved(Model $record): void
    {
        if (($record instanceof Product && ($record->wasRecentlyCreated || $record->wasChanged(['name', 'product_code', 'category_id', 'is_active', 'deleted_at'])))
            || ($record instanceof Category && ($record->wasRecentlyCreated || $record->wasChanged(['parent_id', 'is_active', 'deleted_at'])))) {
            app(ProductTotalCache::class)->invalidate();
        }
        app(CrawlCacheService::class)->invalidate(1 + ((int) $record->getKey() % 16));
    }

    public function deleted(Model $record): void
    {
        if ($record instanceof Product || $record instanceof Category) {
            app(ProductTotalCache::class)->invalidate();
        }
        app(CrawlCacheService::class)->invalidate(1 + ((int) $record->getKey() % 16));
    }
}
