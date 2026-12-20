<?php

namespace App\Observers;

use App\Media\CatalogPathGenerator;
use App\Models\CatalogMedia;
use App\Services\MediaLifecycleService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\MediaCollections\Models\Observers\MediaObserver;

final class CatalogMediaObserver extends MediaObserver
{
    public function created(Media $media): void
    {
        if (in_array($media->disk, ['product_images', 'category_images', 'product_documents'], true)) {
            $directory = (new CatalogPathGenerator)->getPath($media);
            if (CatalogMedia::query()->inCatalogDirectory($media->disk, $directory)->whereKeyNot($media->id)->exists()
                || Storage::disk($media->disk)->directoryExists($directory)) {
                $media->newModelQuery()->whereKey($media->id)->toBase()->delete();
                throw ValidationException::withMessages(['media' => 'Medya klasörü kullanımda. Yüklemeyi yeniden deneyin.']);
            }
        }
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
