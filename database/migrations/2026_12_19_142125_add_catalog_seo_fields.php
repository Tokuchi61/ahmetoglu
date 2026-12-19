<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('catalogs', function (Blueprint $table) {
            $table->string('meta_title', 160)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('og_image_alt')->nullable();
            $table->boolean('is_indexable')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalogs', function (Blueprint $table) {
            $table->dropColumn(['meta_title', 'meta_description', 'og_image_alt', 'is_indexable']);
        });
    }
};
