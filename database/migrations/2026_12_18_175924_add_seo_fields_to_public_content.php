<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'products', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                if ($name === 'categories') {
                    $table->string('meta_title', 160)->nullable();
                    $table->text('meta_description')->nullable();
                }
                $table->string('focus_keyword')->nullable();
                $table->string('og_title')->nullable();
                $table->text('og_description')->nullable();
                $table->string('og_image_alt')->nullable();
                $table->text('canonical_url')->nullable();
                $table->boolean('is_indexable')->nullable();
                $table->boolean('is_followable')->nullable();
                $table->boolean('use_title_suffix')->default(true);
                $table->boolean('custom_social')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (['categories', 'products', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->dropColumn(['focus_keyword', 'og_title', 'og_description', 'og_image_alt', 'canonical_url', 'is_indexable', 'is_followable', 'use_title_suffix', 'custom_social', ...($name === 'categories' ? ['meta_title', 'meta_description'] : [])]);
            });
        }
    }
};
