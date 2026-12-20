<?php

namespace App\Filament\Components;

use App\Media\MediaUploadValidator;
use App\Models\CatalogMedia;
use App\Services\MediaLifecycleService;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ManagedFileUpload extends FileUpload
{
    public function getUploadedFileNameForStorage(TemporaryUploadedFile $file): string
    {
        $name = parent::getUploadedFileNameForStorage($file);
        $media = new CatalogMedia;
        $media->file_name = $name;
        $media->collection_name = $this->getDiskName() === 'local' ? 'documents' : 'image';
        app(MediaUploadValidator::class)->validate($file->getRealPath(), $media, (int) ($this->getMaxSize() ?? 5120) * 1024);
        $lifecycle = app(MediaLifecycleService::class);
        $intent = $lifecycle->trackManaged($this->getDiskName(), $this->getDirectory().'/'.$name, 'upload');
        if (DB::transactionLevel() > 0) {
            DB::afterCommit(fn () => $lifecycle->reconcile($intent));
            DB::afterRollBack(fn () => $lifecycle->reconcile($intent, afterRollback: true));
        }

        return $name;
    }
}
