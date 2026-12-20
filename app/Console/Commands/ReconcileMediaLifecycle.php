<?php

namespace App\Console\Commands;

use App\Services\MediaLifecycleService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('catalog:media-reconcile {--limit=200 : Bir çalışmada incelenecek en fazla günlük} {--grace-hours=24 : Kesilmiş yüklemeler için bekleme süresi}')]
#[Description('Yalnızca kayıtlı medya işlem günlüklerini veritabanıyla karşılaştırarak güvenli temizliği yeniden dener.')]
final class ReconcileMediaLifecycle extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(MediaLifecycleService $lifecycle): int
    {
        $disk = Storage::disk('local');
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        $hours = filter_var($this->option('grace-hours'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 720]]);
        if ($limit === false || $hours === false) {
            $this->error('Limit 1–1000, bekleme süresi 0–720 saat olmalıdır.');

            return self::FAILURE;
        }
        $processed = $pending = 0;
        foreach ($disk->files('media-lifecycle') as $path) {
            if (! str_ends_with($path, '.json') || (str_ends_with($path, '-upload.json') && $disk->lastModified($path) > now()->subHours($hours)->timestamp)) {
                continue;
            }
            if ($lifecycle->reconcile($path)) {
                $processed++;
            } else {
                $pending++;
            }
            if ($processed + $pending >= $limit) {
                break;
            }
        }
        $this->info("Tamamlanan günlük: {$processed}; bekleyen günlük: {$pending}.");

        return $pending > 0 ? self::FAILURE : self::SUCCESS;
    }
}
