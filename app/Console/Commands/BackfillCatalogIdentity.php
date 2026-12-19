<?php

namespace App\Console\Commands;

use App\Models\CatalogMedia;
use App\Services\CatalogIdentityService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('catalog:identity-backfill')]
#[Description('Mevcut medya dosyalarının ilk bütünlük özetlerini kaydeder, eksik veya değişmiş dosyaları raporlar.')]
class BackfillCatalogIdentity extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CatalogIdentityService $identity): int
    {
        $issues = 0;
        foreach (CatalogMedia::query()->lazyById(200) as $media) {
            try {
                $identity->recordChecksum($media);
            } catch (ValidationException $exception) {
                $issues++;
                $this->warn("Medya {$media->uuid} · ".$exception->validator->errors()->first());
            }
        }
        $this->info("Bütünlük özeti geçişi tamamlandı. Bulgu sayısı · {$issues}");

        return $issues > 0 ? self::FAILURE : self::SUCCESS;
    }
}
