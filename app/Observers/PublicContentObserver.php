<?php

namespace App\Observers;

use App\Models\Catalog;
use App\Models\Reference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

final class PublicContentObserver
{
    public function updated(Catalog|Reference $record): void
    {
        foreach ($record instanceof Catalog ? ['upload_path', 'cover_path'] : ['logo'] as $field) {
            if ($record->wasChanged($field) && $record->getRawOriginal($field)) {
                $this->remove($record, $field, $record->getRawOriginal($field));
            }
        }
    }

    public function deleted(Catalog|Reference $record): void
    {
        foreach ($record instanceof Catalog ? ['upload_path', 'cover_path'] : ['logo'] as $field) {
            if ($record->{$field}) {
                $this->remove($record, $field, $record->{$field});
            }
        }
    }

    private function remove(Catalog|Reference $record, string $field, string $path): void
    {
        $model = $record::class;
        $folder = match ($field) {
            'upload_path' => 'catalog-pdfs','cover_path' => 'catalog-covers',default => 'reference-logos'
        };
        if (! str_starts_with($path, $folder.'/') || str_contains(substr($path, strlen($folder) + 1), '/') || str_contains($path, '..') || str_contains($path, '\\')) {
            return;
        }
        DB::afterCommit(function () use ($model, $field, $path): void {
            if ($model::where($field, $path)->exists()) {
                return;
            }
            try {
                Storage::disk($field === 'upload_path' ? 'local' : 'public')->delete($path);
            } catch (\Throwable $error) {
                Log::warning('Kullanılmayan içerik dosyası silinemedi.', ['field' => $field, 'exception_type' => $error::class]);
            }
        });
    }
}
