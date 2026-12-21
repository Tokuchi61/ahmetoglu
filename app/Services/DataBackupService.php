<?php

namespace App\Services;

use App\Jobs\ProcessManualBackup;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Backup\Config\Config;
use Spatie\Backup\Events\DumpingDatabase;
use Spatie\Backup\Tasks\Backup\BackupJobFactory;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;
use Symfony\Component\Finder\Finder;
use Throwable;
use ZipArchive;

/** @phpstan-import-type BackupRecord from BackupHistory */
class DataBackupService
{
    public const SCOPES = [
        'image_folder' => 'Images klasöründeki tüm resimler',
        'project' => 'Proje dosyaları (public_html)',
        'database' => 'Veritabanı (SQL)',
        'images' => 'Görseller',
        'files' => 'Belgeler ve diğer yüklenen dosyalar',
    ];

    public function __construct(private BackupHistory $history, private BackupInventoryService $inventory) {}

    /** @param list<string> $scopes */
    public function queue(User $user, array $scopes, string $name): string
    {
        abort_unless($user->hasRole(User::SUPER_ADMIN, 'web'), 403);
        $this->validate($scopes, $name);
        $backup = $this->history->register($scopes, $name, $user->id);
        try {
            Bus::dispatch(new ProcessManualBackup($backup['id']));
        } catch (Throwable $error) {
            $this->fail($backup['id'], 'Yedek isteği kuyruğa eklenemedi.');
            throw $error;
        }

        return $backup['filename'];
    }

    /** @param list<string> $scopes */
    public function create(array $scopes, string $name): string
    {
        $this->validate($scopes, $name);
        $backup = $this->history->register($scopes, $name, null);
        if (! $this->run($backup['id'])) {
            $message = 'Bir yedekleme çalışıyor. Tamamlandıktan sonra yeniden deneyin.';
            $this->fail($backup['id'], $message);
            throw ValidationException::withMessages(['scopes' => $message]);
        }

        return $backup['filename'];
    }

    public function run(string $id): bool
    {
        if (($this->history->find($id)['status'] ?? null) !== 'pending') {
            return true;
        }

        try {
            $executed = $this->history->exclusive(function () use ($id): bool {
                $backup = $this->history->find($id);
                if (($backup['status'] ?? null) !== 'pending') {
                    return true;
                }
                foreach ($this->history->all() as $old) {
                    if ($old['status'] === 'running') {
                        $this->history->record($old, 'interrupted', 'Önceki işleyici tamamlanmadan durdu.', ['finished_at' => now()->toIso8601String()]);
                    }
                    if (in_array($old['status'], ['running', 'interrupted'], true)) {
                        Storage::disk('local')->deleteDirectory('.backup-staging/'.$old['id']);
                    }
                }
                if ($backup['user_id'] !== null && ! User::find($backup['user_id'])?->hasRole(User::SUPER_ADMIN, 'web')) {
                    throw ValidationException::withMessages(['scopes' => 'İsteği oluşturan kullanıcının yedek yetkisi bulunmuyor.']);
                }
                $backup = $this->history->record($backup, 'running', 'Anlık görüntü hazırlanıyor.', ['started_at' => now()->toIso8601String()]);
                $this->build($backup);

                return true;
            });

            return $executed === true;
        } catch (Throwable $error) {
            $this->fail($id, $error instanceof ValidationException
                ? $error->validator->errors()->first()
                : 'Yedek tamamlanamadı. Son işlem adımını ve uygulama günlüğünü kontrol edin.');
            throw $error;
        }
    }

    public function fail(string $id, string $message, string $status = 'failed'): void
    {
        $backup = $this->history->find($id);
        if ($backup && in_array($backup['status'], ['pending', 'running'], true)) {
            $this->history->record($backup, $status, $message, ['finished_at' => now()->toIso8601String()]);
        }
    }

    /** @param list<string> $scopes */
    private function validate(array $scopes, string $name): void
    {
        validator(
            ['scopes' => $scopes, 'name' => $name],
            ['scopes' => ['required', 'array'], 'scopes.*' => ['in:project,database,image_folder,images,files'], 'name' => ['required', 'string', 'max:60']],
        )->validate();
    }

    /** @param BackupRecord $backup */
    private function build(array $backup): void
    {
        $disk = Storage::disk('local');
        $filename = $backup['filename'];
        $staging = '.backup-staging/'.$backup['id'];
        $content = $disk->path($staging.'/content');
        try {
            $this->captureSnapshot($backup, $content);
            $backup = $this->history->record($backup, 'running', 'Anlık görüntü hazır. ZIP sıkıştırılıyor.');
            $this->archive($staging, $content, $filename);
            $backup = $this->history->record($backup, 'running', 'ZIP envanteri ve dosya özetleri doğrulanıyor.');
            $archive = $disk->path("$staging/output/$filename");
            $this->normalizeArchivePaths($archive);
            $this->inventory->verifyArchive($archive);
            $bytes = filesize($archive);
            $checksum = hash_file('sha256', $archive);
            if (! $bytes || ! $checksum || $disk->exists('backup/'.$filename)
                || ! $disk->move("$staging/output/$filename", 'backup/'.$filename)) {
                throw new RuntimeException('Doğrulanan ZIP yayımlanamadı.');
            }
            $this->history->record($backup, 'completed', 'Doğrulanan ZIP özel yedek klasörüne taşındı.', [
                'bytes' => $bytes, 'checksum' => $checksum, 'finished_at' => now()->toIso8601String(),
            ]);
        } finally {
            $disk->deleteDirectory($staging);
            if (($this->history->find($backup['id'])['status'] ?? null) === 'cancelled') {
                $disk->delete('backup/'.$filename);
            }
        }
    }

    /** @param BackupRecord $backup */
    private function captureSnapshot(array $backup, string $content): void
    {
        $lock = Cache::store(config('queue.catalog_lock_store'))->lock('catalog-data-integrity', 1800);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['scopes' => 'Katalog işlemi sürüyor. Tamamlandıktan sonra yeniden deneyin.']);
        }
        try {
            $this->assertMediaIdle();
            if (DB::transactionLevel() === 0 && in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }

            DB::transaction(function () use ($backup, $content): void {
                $this->inventory->lockCatalog();
                $this->assertMediaIdle();
                $scopes = $backup['scopes'];
                $journals = $this->mediaJournals();
                $files = $this->selectedFiles($scopes);
                if (in_array('database', $scopes, true) && (in_array('project', $scopes, true) || count(array_intersect(['database', 'images', 'files'], $scopes)) === 3)) {
                    $files = [...$files, ...array_map(Storage::disk('local')->path(...), array_keys($journals))];
                }
                $manifest = $this->inventory->capture($scopes, $files);
                $manifest['version'] = 2;
                $manifest['backup_uuid'] = $backup['id'];
                $manifest['media_journal_count'] = count($journals);
                foreach ($files as $source) {
                    $entry = $this->inventory->archivePath($source, in_array('project', $scopes, true));
                    $target = $content.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $entry);
                    File::ensureDirectoryExists(dirname($target));
                    if (! copy($source, $target) || hash_file('sha256', $target) !== $manifest['files'][$entry]) {
                        throw new RuntimeException('Dosya anlık görüntü hazırlanırken değişti.');
                    }
                }
                File::ensureDirectoryExists($content);
                if (in_array('database', $scopes, true)) {
                    $entry = 'db-dumps/database.sql';
                    File::ensureDirectoryExists(dirname($content.'/'.$entry));
                    $dumper = DbDumperFactory::createFromConnection(config('database.default'))->setTimeout(180);
                    event(new DumpingDatabase($dumper));
                    if (function_exists('proc_open')) {
                        $dumper->dumpToFile($content.'/'.$entry);
                    } else {
                        app(NativeMysqlDump::class)->dumpToFile($content.'/'.$entry);
                    }
                    $manifest['files'][$entry] = hash_file('sha256', $content.'/'.$entry);
                }
                $currentFiles = $this->selectedFiles($scopes);
                if (in_array('database', $scopes, true) && (in_array('project', $scopes, true) || count(array_intersect(['database', 'images', 'files'], $scopes)) === 3)) {
                    $currentFiles = [...$currentFiles, ...array_map(Storage::disk('local')->path(...), array_keys($journals))];
                }
                if ($this->mediaJournals() !== $journals || $currentFiles !== $files || $this->inventory->catalogFingerprint() !== $manifest['catalog_fingerprint']) {
                    throw ValidationException::withMessages(['scopes' => 'Katalog, dosya listesi veya medya günlüğü değişti. Yedek yayımlanmadı.']);
                }
                foreach ($files as $source) {
                    if (! is_file($source) || hash_file('sha256', $source) !== $manifest['files'][$this->inventory->archivePath($source, in_array('project', $scopes, true))]) {
                        throw new RuntimeException('Dosya anlık görüntü hazırlanırken değişti veya silindi.');
                    }
                }
                $json = json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                if (File::put($content.'/'.BackupInventoryService::MANIFEST, $json) !== strlen($json)) {
                    throw new RuntimeException('Yedek envanteri yazılamadı.');
                }
            });
        } finally {
            $lock->release();
        }
    }

    private function assertMediaIdle(): void
    {
        if (DB::table('product_transfers')->where('direction', 'import')->whereIn('status', ['pending', 'running'])->exists()
            || DB::table('product_transfer_media')->whereIn('status', ['pending', 'running'])->exists()) {
            throw ValidationException::withMessages(['scopes' => 'İçe aktarma veya görsel dönüşümleri sürüyor. Tamamlandıktan sonra yeniden deneyin.']);
        }
    }

    /** @return array<string, string> */
    private function mediaJournals(): array
    {
        $disk = Storage::disk('local');
        $journals = [];
        foreach ($disk->files('media-lifecycle') as $path) {
            if (! str_ends_with($path, '-delete.json')) {
                throw ValidationException::withMessages(['scopes' => 'Tamamlanmamış medya yüklemesi veya geçici günlük var. Medya işlemlerini kontrol edin.']);
            }
            $checksum = hash_file('sha256', $disk->path($path));
            if (! $checksum) {
                throw new RuntimeException('Medya günlüğü okunamadı.');
            }
            $journals[$path] = $checksum;
        }
        ksort($journals);

        return $journals;
    }

    private function archive(string $staging, string $content, string $filename): void
    {
        $original = app(Config::class);
        try {
            $config = config('backup');
            $config['backup']['source']['databases'] = [];
            $config['backup']['source']['files']['include'] = [realpath($content)];
            $config['backup']['source']['files']['relative_path'] = realpath($content);
            $config['backup']['destination']['disks'] = ['local'];
            $config['backup']['temporary_directory'] = Storage::disk('local')->path($staging.'/spatie');
            $backupConfig = Config::fromArray($config);
            app()->instance(Config::class, $backupConfig);
            BackupJobFactory::createFromConfig($backupConfig)
                ->disableSignals()
                ->setDestinationPath($staging.'/output')
                ->setFilename($filename)
                ->run();
        } finally {
            app()->instance(Config::class, $original);
        }
    }

    private function normalizeArchivePaths(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Yedek ZIP dosyası açılamadı.');
        }
        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $original = $zip->getNameIndex($index);
                $entry = str_replace('\\', '/', $original);
                if ($original !== $entry && ! $zip->renameIndex($index, $entry)) {
                    throw new RuntimeException('Arşiv dosya yolları düzenlenemedi.');
                }
            }
        } finally {
            if (! $zip->close()) {
                throw new RuntimeException('Yedek ZIP dosyası kapatılamadı.');
            }
        }
    }

    /** @param list<string> $scopes
     * @return list<string> */
    private function selectedFiles(array $scopes): array
    {
        if (in_array('project', $scopes, true)) {
            $files = [];
            $excluded = [
                'storage/app/private/backup',
                'storage/app/private/.backup-staging',
                'storage/app/private/.backup-temp',
                'storage/logs',
            ];
            foreach (Finder::create()->files()->ignoreDotFiles(false)->ignoreVCS(false)->in(base_path())->exclude($excluded) as $file) {
                if (! $file->isLink()) {
                    $path = $file->getRealPath();
                    $files[$this->inventory->archivePath($path, true)] = $path;
                }
            }
            ksort($files);

            return array_values($files);
        }
        $imageFolder = in_array('image_folder', $scopes, true);
        $images = $imageFolder || in_array('images', $scopes, true);
        $documents = in_array('files', $scopes, true);
        if (! $images && ! $documents) {
            return [];
        }
        $roots = array_filter($imageFolder ? [Storage::disk('public')->path('images')] : [
            Storage::disk('public')->path(''),
            Storage::disk('local')->path('catalog-pdfs'),
            Storage::disk('product_images')->path(''),
            Storage::disk('category_images')->path(''),
            Storage::disk('product_documents')->path(''),
        ], is_dir(...));
        $files = [];
        if ($roots !== []) {
            foreach (Finder::create()->files()->in($roots) as $file) {
                $isImage = preg_match('/\.(avif|bmp|gif|heic|ico|jpe?g|png|svg|tiff?|webp)$/i', $file->getFilename()) === 1;
                if (! $file->isLink() && ($isImage ? $images : $documents)) {
                    $path = $file->getRealPath();
                    $entry = $this->inventory->archivePath($path);
                    if (isset($files[$entry]) && $files[$entry] !== $path) {
                        throw new RuntimeException('Aynı yedek yoluna birden fazla dosya eşleşiyor.');
                    }
                    $files[$entry] = $path;
                }
            }
        }
        ksort($files);

        return array_values($files);
    }
}
