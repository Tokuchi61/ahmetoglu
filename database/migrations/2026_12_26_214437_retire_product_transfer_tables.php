<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('jobs')->whereIn('queue', ['product-transfers', 'product-media'])->delete();
        DB::table('failed_jobs')->whereIn('queue', ['product-transfers', 'product-media'])->delete();
        Schema::dropIfExists('product_transfer_media');
        Schema::dropIfExists('product_transfer_rows');
        Schema::dropIfExists('product_transfers');
    }

    public function down(): void
    {
        $migration = require __DIR__.'/2026_12_19_185247_create_product_transfers_table.php';
        $migration->up();
    }
};
