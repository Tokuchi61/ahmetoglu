<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class RunHostedQueue extends Command
{
    protected $signature = 'queue:hosted {queue : product-transfers, product-media, manual-backups veya seo}';

    protected $description = 'Paylaşımlı sunucuda bir kuyruğu dış süreç zaman sınırıyla işler.';

    public function handle(): int
    {
        $queue = $this->argument('queue');
        $profile = match ($queue) {
            'product-transfers', 'product-media' => [$queue, 120],
            'manual-backups' => [$queue, 900],
            'seo' => ['database', 60],
            default => null,
        };
        if ($profile === null) {
            $this->error('Geçersiz kuyruk.');

            return self::INVALID;
        }

        [$connection, $jobTimeout] = $profile;
        $processTimeout = $jobTimeout + 15;
        if ((int) config("queue.connections.{$connection}.retry_after") <= $processTimeout) {
            $this->error('Kuyruk rezervasyon süresi işleyicinin dış zaman sınırından uzun olmalıdır.');

            return self::FAILURE;
        }

        $lock = Cache::store(config('queue.catalog_lock_store'))->lock('hosted-queue:'.$queue, $processTimeout + 30);
        if (! $lock->get()) {
            return self::SUCCESS;
        }

        try {
            $worker = new Process([
                PHP_BINARY, '-d', 'memory_limit=256M', base_path('artisan'), 'queue:work', $connection,
                '--queue='.$queue, '--timeout='.$jobTimeout, '--memory=224', '--tries='.($queue === 'manual-backups' ? 0 : 3),
                '--stop-when-empty', '--max-time=25', '--no-interaction',
            ], base_path(), timeout: $processTimeout);

            return $worker->run(function (string $type, string $buffer): void {
                $this->output->write($buffer);
            }) === 0 ? self::SUCCESS : self::FAILURE;
        } catch (ProcessTimedOutException $error) {
            report($error);
            $this->error('Kuyruk işleyicisi dış zaman sınırında durduruldu. Rezervasyon süresi dolunca iş yeniden alınabilir.');

            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }
}
