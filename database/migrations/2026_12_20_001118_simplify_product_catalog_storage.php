<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('category_product') && DB::table('category_product')->select('product_id')->groupBy('product_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Birden fazla kategorisi olan ürünler önce tek kategoriye taşınmalıdır.');
        }
        if (! Schema::hasColumn('products', 'category_id')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
                $table->json('specifications')->nullable();
                $table->index(['category_id', 'is_active', 'deleted_at'], 'products_category_visibility');
            });
        }
        if (Schema::hasTable('category_product')) {
            foreach (DB::table('category_product')->orderBy('product_id')->cursor() as $link) {
                DB::table('products')->where('id', $link->product_id)->update(['category_id' => $link->category_id]);
            }
        }
        if (Schema::hasTable('product_attributes')) {
            DB::table('products')->orderBy('id')->chunkById(200, function ($products): void {
                $attributes = DB::table('product_attributes')->whereIn('product_id', $products->pluck('id'))->orderBy('sort_order')->orderBy('id')->get()->groupBy('product_id');
                foreach ($products as $product) {
                    $specifications = ($attributes[$product->id] ?? collect())->map(fn ($row): array => ['name' => $row->name, 'value' => $row->value, 'sort_order' => $row->sort_order])->values()->all();
                    DB::table('products')->where('id', $product->id)->update(['specifications' => json_encode($specifications, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
                }
            });
        }
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('catalog_totals')) {
            foreach (['category_product' => ['INSERT', 'UPDATE', 'DELETE'], 'products' => ['UPDATE', 'DELETE'], 'categories' => ['DELETE']] as $table => $events) {
                foreach ($events as $event) {
                    DB::unprepared("DROP TRIGGER IF EXISTS catalog_parallel_{$table}_{$event}");
                }
            }
        }
        foreach (['related_products', 'category_product', 'product_attributes', 'catalog_totals', 'content_file_cleanups'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Veri kaybettiren eski yapıya dönüş yalnızca geçiş öncesi tam yedekten yapılır.
    }
};
