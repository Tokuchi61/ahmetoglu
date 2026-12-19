<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->string('meta_title', 160)->nullable();
            $table->text('meta_description')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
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
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug', 180)->unique();
            $table->string('product_code', 100)->nullable()->unique();
            $table->uuid('uuid')->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->string('meta_title', 160)->nullable();
            $table->text('meta_description')->nullable();
            $table->index(['is_active', 'deleted_at', DB::raw('is_featured DESC'), 'sort_order', 'id'], 'products_catalog_order');
            $table->index(['is_active', 'deleted_at', DB::raw('is_featured DESC'), 'sort_order', 'id', 'name', 'product_code'], 'products_search_cover');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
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
        });

        Schema::create('product_attributes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('value', 500);
            $table->unsignedInteger('sort_order')->default(0);
            $table->index(['product_id', 'sort_order']);
            $table->timestamps();
        });
        Schema::create('category_product', function (Blueprint $table): void {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
        });
        Schema::create('related_products', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_product_id')->constrained('products')->cascadeOnDelete();
            $table->primary(['product_id', 'related_product_id']);
        });
    }

    public function down(): void
    {
        foreach (['related_products', 'category_product', 'product_attributes', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
