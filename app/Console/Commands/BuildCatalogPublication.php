<?php

namespace App\Console\Commands;

use App\Services\CatalogPublicationService;
use Illuminate\Console\Command;
use Throwable;

final class BuildCatalogPublication extends Command
{
    protected $signature = 'catalog:build-publication {directory : SQL ve ZIP için yeni çıktı klasörü}';

    protected $description = 'Yerel ürün ve kategorilerden SQL ve görsel ZIP yayın paketi hazırlar.';

    public function handle(CatalogPublicationService $publication): int
    {
        try {
            $manifest = $publication->build($this->argument('directory'));
        } catch (Throwable $error) {
            report($error);
            $this->error($error->getMessage());

            return self::FAILURE;
        }
        $this->info($manifest['products'].' ürün, '.$manifest['categories'].' kategori, '.count($manifest['media']).' medya için SQL ve ZIP hazırlandı.');

        return self::SUCCESS;
    }
}
