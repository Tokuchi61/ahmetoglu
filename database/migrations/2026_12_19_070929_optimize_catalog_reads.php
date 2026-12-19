<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const EVENTS = [
        'category_product' => ['INSERT', 'UPDATE', 'DELETE'],
        'products' => ['UPDATE', 'DELETE'],
        'categories' => ['DELETE'],
    ];

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->index(['is_active', 'deleted_at', DB::raw('is_featured DESC'), 'sort_order', 'id', 'name', 'product_code'], 'products_search_cover');
        });
        Schema::create('catalog_totals', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('revision')->default(0);
            $table->char('visibility', 64)->nullable();
            $table->unsignedBigInteger('total')->nullable();
            $table->timestamp('expires_at')->nullable();
        });

        try {
            foreach (self::EVENTS as $table => $events) {
                foreach ($events as $event) {
                    $condition = ($table === 'products' && $event === 'UPDATE')
                        ? ' AND (NOT (BINARY OLD.name <=> BINARY NEW.name) OR NOT (BINARY OLD.product_code <=> BINARY NEW.product_code) OR OLD.is_active <> NEW.is_active OR NOT (OLD.deleted_at <=> NEW.deleted_at))' : '';
                    DB::unprepared("CREATE TRIGGER catalog_{$table}_{$event} AFTER {$event} ON {$table}
                        FOR EACH ROW UPDATE catalog_totals SET revision = revision + 1 WHERE id = 0{$condition}");
                }
            }
        } catch (QueryException $error) {
            if (! in_array($error->errorInfo[1] ?? 0, [1142, 1227, 1419], true)) {
                throw $error;
            }

            // Tetikleyici yetkisi olmayan paylaşımlı sunucuda doğrudan sayım devam eder.
            return;
        }
        DB::table('catalog_totals')->insert(array_map(fn (int $id): array => ['id' => $id], range(0, 65)));
    }

    public function down(): void
    {
        foreach (self::EVENTS as $table => $events) {
            foreach ($events as $event) {
                $name = "catalog_{$table}_{$event}";
                if (DB::table('information_schema.TRIGGERS')->where('TRIGGER_SCHEMA', DB::getDatabaseName())->where('TRIGGER_NAME', $name)->exists()) {
                    DB::unprepared("DROP TRIGGER {$name}");
                }
            }
        }
        Schema::dropIfExists('catalog_totals');
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_search_cover');
        });
    }
};
