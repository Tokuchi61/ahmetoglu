<?php

namespace App\Console\Commands;

use App\Services\CatalogPackageService;
use App\Services\CatalogSpreadsheet;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('catalog:package {operation : export veya import} {archive : Özel depolamadaki dosya adı} {--include=* : categories, products, media veya settings} {--tables : Excel, CSV veya çift biçimli ZIP tablo aktarımı}')]
#[Description('Kategorileri, ürünleri, medyayı ve site ayarlarını bir ZIP paketiyle aktarır.')]
final class TransferCatalogPackage extends Command
{
    public function handle(CatalogPackageService $packages, CatalogSpreadsheet $spreadsheet): int
    {
        $operation = $this->argument('operation');
        $filename = $this->argument('archive');
        $format = pathinfo($filename, PATHINFO_EXTENSION);
        $tables = $this->option('tables');
        $formats = match (true) {
            ! $tables => ['zip'],
            $operation === 'import' => ['xlsx', 'csv'],
            default => ['xlsx', 'csv', 'zip'],
        };

        if (! in_array($operation, ['export', 'import'], true) || ! in_array($format, $formats, true)
            || ! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,120}\.(?:xlsx|csv|zip)$/D', $filename)) {
            $this->error('İşleme uygun bir Excel, CSV veya ZIP dosya adı belirtilmelidir.');

            return self::INVALID;
        }

        try {
            $disk = Storage::disk('local');
            $directory = $operation === 'export' ? 'export' : 'import';
            $disk->makeDirectory($directory);
            $path = $disk->path($directory.'/'.$filename);
            $scopes = $this->option('include');
            if ($tables) {
                if ($operation === 'export') {
                    if (is_file($path)) {
                        $this->error('Bu adla bir aktarım dosyası zaten var.');

                        return self::FAILURE;
                    }
                    $parts = $spreadsheet->export($path, $format, $scopes);
                    if ($format !== 'zip') {
                        foreach ($parts as $part) {
                            $this->line($disk->path($directory.'/'.$part['filename']));
                        }

                        return self::SUCCESS;
                    }
                } else {
                    $spreadsheet->import($path, $format);
                }
                $this->info('Tablo aktarımı tamamlandı · '.$path);

                return self::SUCCESS;
            }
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
