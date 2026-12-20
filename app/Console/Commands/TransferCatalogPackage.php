<?php

namespace App\Console\Commands;

use App\Services\CatalogPackageService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('catalog:package {operation : export veya import} {archive : Özel depolamadaki ZIP dosya adı} {--include=* : categories, products, media veya settings}')]
#[Description('Kategorileri, ürünleri, medyayı ve site ayarlarını bir ZIP paketiyle aktarır.')]
final class TransferCatalogPackage extends Command
{
    public function handle(CatalogPackageService $packages): int
    {
        $operation = $this->argument('operation');
        $filename = $this->argument('archive');

        if (! in_array($operation, ['export', 'import'], true) || ! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,120}\.zip$/D', $filename)) {
            $this->error('İşlem export veya import olmalı ve geçerli bir ZIP dosya adı belirtilmelidir.');

            return self::INVALID;
        }

        try {
            $disk = Storage::disk('local');
            $directory = $operation === 'export' ? 'export' : 'import';
            $disk->makeDirectory($directory);
            $path = $disk->path($directory.'/'.$filename);
            $scopes = $this->option('include');
            $counts = $operation === 'export' ? $packages->export($path, $scopes) : $packages->import($path, $scopes);
            $this->info(sprintf('%d kategori, %d ürün, %d medya, %d site ayarı · %s',
                $counts['categories'], $counts['products'], $counts['media'], $counts['settings'], $path));

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
