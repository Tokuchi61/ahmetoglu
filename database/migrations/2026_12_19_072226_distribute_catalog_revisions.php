<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const EVENTS = [
        'category_product' => ['INSERT', 'UPDATE', 'DELETE'],
        'products' => ['UPDATE', 'DELETE'],
        'categories' => ['DELETE'],
    ];

    public function up(): void
    {
        if (! DB::table('catalog_totals')->where('id', 0)->exists()) {
            return;
        }
        $this->replaceTriggers(true);
        DB::transaction(function (): void {
            DB::table('catalog_totals')->insertOrIgnore(array_map(fn (int $id): array => ['id' => $id], range(66, 81)));
            DB::table('catalog_totals')->whereBetween('id', [1, 65])->update(['total' => null]);
        });
    }

    public function down(): void
    {
        if (! DB::table('catalog_totals')->where('id', 66)->exists()) {
            return;
        }
        $this->replaceTriggers(false);
        DB::transaction(function (): void {
            DB::table('catalog_totals')->whereBetween('id', [66, 81])->delete();
            DB::table('catalog_totals')->whereBetween('id', [1, 65])->update(['total' => null]);
        });
    }

    private function replaceTriggers(bool $distributed): void
    {
        $create = $distributed ? 'catalog_parallel' : 'catalog';
        $remove = $distributed ? 'catalog' : 'catalog_parallel';
        $slot = $distributed ? '66 + MOD(CONNECTION_ID(), 16)' : '0';
        foreach (self::EVENTS as $table => $events) {
            foreach ($events as $event) {
                $body = "UPDATE catalog_totals SET revision = revision + 1 WHERE id = {$slot}";
                if ($table === 'products' && $event === 'UPDATE') {
                    $body = "BEGIN IF NOT (BINARY OLD.name <=> BINARY NEW.name) OR NOT (BINARY OLD.product_code <=> BINARY NEW.product_code)
                        OR OLD.is_active <> NEW.is_active OR NOT (OLD.deleted_at <=> NEW.deleted_at)
                        THEN {$body}; END IF; END";
                }
                $name = "{$create}_{$table}_{$event}";
                if (! DB::table('information_schema.TRIGGERS')->where('TRIGGER_SCHEMA', DB::getDatabaseName())->where('TRIGGER_NAME', $name)->exists()) {
                    DB::unprepared("CREATE TRIGGER {$name} AFTER {$event} ON {$table} FOR EACH ROW {$body}");
                }
            }
        }
        foreach (self::EVENTS as $table => $events) {
            foreach ($events as $event) {
                DB::unprepared("DROP TRIGGER IF EXISTS {$remove}_{$table}_{$event}");
            }
        }
    }
};
