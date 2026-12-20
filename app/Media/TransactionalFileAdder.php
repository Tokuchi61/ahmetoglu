<?php

namespace App\Media;

use App\Services\MediaLifecycleService;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\RemoteFile;
use Throwable;

class TransactionalFileAdder extends FileAdder
{
    protected function processMediaItem(HasMedia $model, Media $media, FileAdder $fileAdder): void
    {
        $this->guardAgainstDisallowedFileAdditions($media);
        $remote = $fileAdder->file instanceof RemoteFile ? $fileAdder->file : null;
        $source = $remote ? Storage::disk($remote->getDisk())->path($remote->getKey()) : $fileAdder->pathToFile;
        app(MediaUploadValidator::class)->validate($source, $media);
        $preserve = $fileAdder->preserveOriginal;
        $fileAdder->preserveOriginal = true;
        try {
            $model->getConnection()->transaction(function () use ($model, $media, $fileAdder, $source, $remote, $preserve): void {
                $model->newQuery()->withoutGlobalScope(SoftDeletingScope::class)->whereKey($model->getKey())->lockForUpdate()->firstOrFail();
                parent::processMediaItem($model, $media, $fileAdder);
                app(MediaLifecycleService::class)->uploaded($media);
                if (! $preserve) {
                    $model->getConnection()->afterCommit(function () use ($source, $remote): void {
                        try {
                            if ($remote) {
                                Storage::disk($remote->getDisk())->delete($remote->getKey());
                            } elseif (is_file($source) && ! unlink($source)) {
                                throw new \RuntimeException('Geçici yükleme silinemedi.');
                            }
                        } catch (Throwable $error) {
                            Log::warning('Medya kaydedildi; yükleme kaynağı temizlenemedi.', ['exception_type' => $error::class]);
                        }
                    });
                }
            });
        } finally {
            $fileAdder->preserveOriginal = $preserve;
        }
    }
}
