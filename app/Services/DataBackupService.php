<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Backup\Config\Config;
use Spatie\Backup\Tasks\Backup\BackupJobFactory;
use Symfony\Component\Finder\Finder;
use ZipArchive;

class DataBackupService
{
    public const SCOPES = [
        'database' => 'Veritabanı (SQL)',
        'images' => 'Görseller',
        'files' => 'Belgeler ve diğer yüklenen dosyalar',
    ];

    /** @param list<string> $scopes */
    public function create(array $scopes, string $name): string
    {
        validator(
            ['scopes' => $scopes, 'name' => $name],
            ['scopes' => ['required', 'array'], 'scopes.*' => ['in:database,images,files'], 'name' => ['required', 'string', 'max:60']],
        )->validate();

        $lock = Cache::store(config('queue.catalog_lock_store'))->lock('catalog-data-integrity', 3600);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['scopes' => 'Bir yedekleme sürüyor. Tamamlandıktan sonra yeniden deneyin.']);
        }

        $suffix = Str::lower(Str::random(8));
        $filename = now('Europe/Istanbul')->format('Y-m-d_H-i-s').'_'.(Str::slug($name) ?: 'yedek')."_{$suffix}.zip";
        $staging = ".backup-staging/{$suffix}";
        $disk = Storage::disk('local');
        $originalConfig = app(Config::class);
        $transactionLevel = DB::transactionLevel();

        try {
            if (DB::table('product_transfers')->where('direction', 'import')->whereIn('status', ['pending', 'running'])->exists()
                || DB::table('product_transfer_media')->whereIn('status', ['pending', 'running'])->exists()) {
                throw ValidationException::withMessages(['scopes' => 'İçe aktarma veya görsel dönüşümleri sürüyor. Yedeklemeyi işlem tamamlandıktan sonra başlatın.']);
            }
            $inventory = app(BackupInventoryService::class);
            if ($transactionLevel === 0 && in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }
            DB::beginTransaction();
            $inventory->lockCatalog();
            $files = $this->selectedFiles($scopes);
            $manifest = $inventory->capture($scopes, $files);
            $content = $disk->path($staging.'/content');
            foreach ($files as $source) {
                $target = $content.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $inventory->archivePath($source));
                File::ensureDirectoryExists(dirname($target));
                if (! copy($source, $target) || hash_file('sha256', $target) !== $manifest['files'][$inventory->archivePath($source)]) {
                    throw new RuntimeException('Dosya yedekleme sırasında değişti. Yedek yayımlanmadı.');
                }
            }
            File::ensureDirectoryExists($content);
            File::put($content.DIRECTORY_SEPARATOR.BackupInventoryService::MANIFEST, json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

            $config = config('backup');
            $config['backup']['source']['databases'] = in_array('database', $scopes, true) ? [config('database.default')] : [];
            $config['backup']['source']['files']['include'] = [realpath($content)];
            $config['backup']['source']['files']['relative_path'] = realpath($content);
            $backupConfig = Config::fromArray($config);
            app()->instance(Config::class, $backupConfig);

            BackupJobFactory::createFromConfig($backupConfig)
                ->disableSignals()
                ->setDestinationPath($staging.'/output')
                ->setFilename($filename)
                ->run();

            $archive = $disk->path("{$staging}/output/{$filename}");
            $this->finalizeManifest($archive, $manifest);
            $inventory->verifyArchive($archive);
            if ($inventory->catalogFingerprint() !== $manifest['catalog_fingerprint']
                || count($files) !== count($this->selectedFiles($scopes))) {
                throw new RuntimeException('Katalog yedekleme sırasında değişti. Tutarsız yedek yayımlanmadı.');
            }
            foreach ($files as $source) {
                if (! is_file($source) || hash_file('sha256', $source) !== $manifest['files'][$inventory->archivePath($source)]) {
                    throw new RuntimeException('Dosya yedekleme sırasında değişti veya silindi. Yedek yayımlanmadı.');
                }
            }

            DB::commit();
            if (! $disk->move("{$staging}/output/{$filename}", "backup/{$filename}")) {
                throw new RuntimeException('ZIP dosyası yedek klasörüne taşınamadı.');
            }

            return $filename;
        } finally {
            if (DB::transactionLevel() > $transactionLevel) {
                DB::rollBack();
            }
            app()->instance(Config::class, $originalConfig);
            try {
                $disk->deleteDirectory($staging);
            } finally {
                $lock->release();
            }
        }
    }

    /** @param array<string, mixed> $manifest */
    private function finalizeManifest(string $path, array $manifest): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Yedek ZIP dosyası açılamadı.');
        }
        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $originalName = $zip->getNameIndex($index);
                $entry = str_replace('\\', '/', $originalName);
                if ($originalName !== $entry && ! $zip->renameName($originalName, $entry)) {
                    throw new RuntimeException('Yedek arşivi dosya yolları düzenlenemedi.');
                }
            }
        } finally {
            $zip->close();
        }
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Yedek ZIP dosyası yeniden açılamadı.');
        }
        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->getNameIndex($index);
                if (str_starts_with($entry, 'db-dumps/')) {
                    $stream = $zip->getStream($entry);
                    if ($stream === false) {
                        throw new RuntimeException('SQL dökümü okunamadı.');
                    }
                    try {
                        $hash = hash_init('sha256');
                        hash_update_stream($hash, $stream);
                        $manifest['files'][$entry] = hash_final($hash);
                    } finally {
                        fclose($stream);
                    }
                }
            }
            if (in_array('database', $manifest['scopes'], true)
                && ! collect(array_keys($manifest['files']))->contains(fn (string $file): bool => str_starts_with($file, 'db-dumps/'))) {
                throw new RuntimeException('Yedekte SQL dökümü bulunamadı.');
            }
            if (! $zip->addFromString(BackupInventoryService::MANIFEST, json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE))) {
                throw new RuntimeException('Yedek envanteri kaydedilemedi.');
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  list<string>  $scopes
     * @return list<string>
     */
    private function selectedFiles(array $scopes): array
    {
        $images = in_array('images', $scopes, true);
        $documents = in_array('files', $scopes, true);
        if (! $images && ! $documents) {
            return [];
        }

        $roots = array_filter([
            Storage::disk('public')->path(''),
            Storage::disk('local')->path('catalog-pdfs'),
            Storage::disk('product_images')->path(''),
            Storage::disk('category_images')->path(''),
            Storage::disk('product_documents')->path(''),
        ], is_dir(...));
        if ($roots === []) {
            return [];
        }

        $files = [];
        foreach (Finder::create()->files()->in($roots) as $file) {
            $isImage = preg_match('/\.(avif|bmp|gif|heic|ico|jpe?g|png|svg|tiff?|webp)$/i', $file->getFilename()) === 1;
            if (! $file->isLink() && ($isImage ? $images : $documents)) {
                $files[] = $file->getPathname();
            }
        }

        return array_values(array_unique($files));
    }
}
