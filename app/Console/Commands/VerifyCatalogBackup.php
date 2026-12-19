<?php

namespace App\Console\Commands;

use App\Services\BackupInventoryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('catalog:verify-backup {archive : Kontrol edilecek ZIP dosyasının yolu} {--restored : UUID ve dosya özetlerini geri yüklenen katalogla da karşılaştır}')]
#[Description('Yedek ZIP dosyasının envanterini, dosya özetlerini ve ürün-medya ilişkilerini doğrular.')]
class VerifyCatalogBackup extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(BackupInventoryService $inventory): int
    {
        try {
            $manifest = $inventory->verifyArchive($this->argument('archive'));
            if ($this->option('restored')) {
                $inventory->verifyRestoredCatalog($manifest);
            }
            $this->info('Yedek bütünlüğü doğrulandı · '.$manifest['backup_uuid']);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
