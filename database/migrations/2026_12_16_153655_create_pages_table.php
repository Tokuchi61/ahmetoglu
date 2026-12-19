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
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug', 180)->unique();
            $table->longText('content');
            $table->boolean('is_active')->default(false)->index();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->string('focus_keyword')->nullable();
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image_alt')->nullable();
            $table->text('canonical_url')->nullable();
            $table->boolean('is_indexable')->nullable();
            $table->boolean('is_followable')->nullable();
            $table->boolean('use_title_suffix')->default(true);
            $table->boolean('custom_social')->default(false);
            $table->boolean('show_in_menu')->default(false);
            $table->boolean('show_in_footer')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
