<?php

namespace App\Console\Commands;

use App\Services\ManagedFileService;
use Illuminate\Console\Command;

final class CleanupContentFiles extends Command
{
    protected $signature = 'content:cleanup-files {--limit=100 : Bir turda denenecek en fazla kayıt}';

    protected $description = 'Başarısız içerik dosyası temizliğini tekrar dener; kullanılan dosyaları korur.';

    public function handle(ManagedFileService $files): int
    {
        $count = $files->retry(max(1, min(1000, (int) $this->option('limit'))));
        $this->info($count.' dosya temizlik kaydı kontrol edildi.');

        return self::SUCCESS;
    }
}
