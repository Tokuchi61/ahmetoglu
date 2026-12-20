<?php

namespace App\Jobs;

use App\Services\DataBackupService;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class ProcessManualBackup implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 0;

    public bool $failOnTimeout = true;

    public function __construct(public string $backupId)
    {
        $this->onConnection('manual-backups')->onQueue('manual-backups');
    }

    public function handle(DataBackupService $backup): void
    {
        if (! $backup->run($this->backupId)) {
            $this->release(30);
        }
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addDay();
    }

    public function failed(?Throwable $exception): void
    {
        app(DataBackupService::class)->fail($this->backupId, 'Yedek işleyicisi işlemi tamamlamadan durdu.', 'interrupted');
    }
}
