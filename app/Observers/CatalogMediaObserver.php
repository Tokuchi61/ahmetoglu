<?php

namespace App\Observers;

use App\Services\MediaLifecycleService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\MediaCollections\Models\Observers\MediaObserver;

final class CatalogMediaObserver extends MediaObserver
{
    public function created(Media $media): void
    {
        $intent = app(MediaLifecycleService::class)->track($media, 'upload');
        $media->getConnection()->afterRollBack(fn () => app(MediaLifecycleService::class)->reconcile($intent, afterRollback: true));
    }

    public function deleting(Media $media): void
    {
        app(MediaLifecycleService::class)->track($media, 'delete');
    }

    public function deleted(Media $media): void
    {
        $intent = app(MediaLifecycleService::class)->intentPath($media, 'delete');
        $media->getConnection()->afterCommit(fn () => app(MediaLifecycleService::class)->reconcile($intent));
    }
}
