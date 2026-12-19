<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Backup\Config\Config;
use Spatie\Backup\Tasks\Backup\BackupJobFactory;
use Symfony\Component\Finder\Finder;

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

        $lock = Cache::lock('admin-data-backup', 3600);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['scopes' => 'Bir yedekleme sürüyor. Tamamlandıktan sonra yeniden deneyin.']);
        }

        $suffix = Str::lower(Str::random(8));
        $filename = now('Europe/Istanbul')->format('Y-m-d_H-i-s').'_'.(Str::slug($name) ?: 'yedek')."_{$suffix}.zip";
        $staging = ".backup-staging/{$suffix}";
        $disk = Storage::disk('local');

        try {
            $config = config('backup');
            $config['backup']['source']['databases'] = in_array('database', $scopes, true) ? [config('database.default')] : [];
            $config['backup']['source']['files']['include'] = $this->selectedFiles($scopes);

            BackupJobFactory::createFromConfig(Config::fromArray($config))
                ->disableSignals()
                ->setDestinationPath($staging)
                ->setFilename($filename)
                ->run();

            if (! $disk->move("{$staging}/{$filename}", "backup/{$filename}")) {
                throw new RuntimeException('ZIP dosyası yedek klasörüne taşınamadı.');
            }

            return $filename;
        } finally {
            try {
                $disk->deleteDirectory($staging);
            } finally {
                $lock->release();
            }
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

        return $files;
    }
}
