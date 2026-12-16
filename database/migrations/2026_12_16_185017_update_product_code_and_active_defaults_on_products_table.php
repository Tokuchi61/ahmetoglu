<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('product_code', 100)->nullable()->change();
            $table->boolean('is_active')->default(true)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('products')->whereNull('product_code')->exists()) {
            throw new RuntimeException('Geri almadan önce çöp kutusu dahil tüm ürünlere benzersiz kod girin.');
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->string('product_code', 100)->nullable(false)->change();
            $table->boolean('is_active')->default(false)->change();
        });
    }
};
