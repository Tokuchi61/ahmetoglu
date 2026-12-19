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
        Schema::table('references', function (Blueprint $table) {
            $table->boolean('show_on_home')->default(false);
            $table->index(['show_on_home', 'is_active', 'sort_order'], 'references_home_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('references', function (Blueprint $table) {
            $table->dropIndex('references_home_order');
            $table->dropColumn('show_on_home');
        });
    }
};
