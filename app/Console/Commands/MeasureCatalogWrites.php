<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('catalog:measure-writes {worker}')]
#[Description('İzole ölçüm veritabanında geri alınan toplu ürün güncellemelerini ölçer')]
final class MeasureCatalogWrites extends Command
{
    public function handle(): int
    {
        $worker = filter_var($this->argument('worker'), FILTER_VALIDATE_INT);
        if (! app()->environment('benchmark') || $worker === false || $worker < 0 || $worker > 7 ||
            config('database.connections.mysql.host') !== '127.0.0.1' ||
            DB::connection()->getDriverName() !== 'mysql' ||
            DB::selectOne('SELECT DATABASE() AS db')->db !== 'ahmetoglu_app_benchmark' ||
            ! str_ends_with(storage_path(), 'audit-run')) {
            $this->error('Ayrılmış yerel ölçüm ortamı gerekli.');

            return self::FAILURE;
        }
        $ids = DB::table('products')->orderBy('id')->offset($worker * 100)->limit(20)->pluck('id');
        if ($ids->count() !== 20) {
            return self::FAILURE;
        }
        $this->line('READY');
        if (trim((string) fgets(STDIN)) !== 'START') {
            return self::FAILURE;
        }
        $samples = [];
        for ($i = 0; $i < 60; $i++) {
            $start = hrtime(true);
            DB::beginTransaction();
            try {
                $updated = DB::table('products')->whereIn('id', $ids)->update(['is_active' => DB::raw('1 - is_active')]);
                if ($updated !== 20) {
                    return self::FAILURE;
                }
            } finally {
                DB::rollBack();
            }
            $samples[] = (hrtime(true) - $start) / 1e6;
        }
        $this->line(json_encode($samples, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
