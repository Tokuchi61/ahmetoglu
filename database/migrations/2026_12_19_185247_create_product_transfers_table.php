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
        Schema::create('product_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 6);
            $table->string('status', 12)->default('pending');
            $table->string('format', 4);
            $table->string('filename');
            $table->string('path');
            $table->unsignedSmallInteger('row_limit')->default(5000);
            $table->unsignedBigInteger('after_product_id')->default(0);
            $table->unsignedBigInteger('last_product_id')->nullable();
            $table->unsignedSmallInteger('total_rows')->default(0);
            $table->unsignedSmallInteger('processed_rows')->default(0);
            $table->json('row_errors')->nullable();
            $table->string('failure_message')->nullable();
            $table->timestamp('prepared_at')->nullable();
            $table->unsignedInteger('media_total')->default(0);
            $table->unsignedInteger('media_processed')->default(0);
            $table->unsignedInteger('media_failed')->default(0);
            $table->json('media_errors')->nullable();
            $table->timestamps();
            $table->index(['direction', 'id']);
        });
        Schema::create('product_transfer_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transfer_id')->constrained('product_transfers')->cascadeOnDelete();
            $table->unsignedSmallInteger('row_number');
            $table->json('payload');
            $table->string('normalized_code', 100)->nullable();
            $table->string('status', 12)->default('pending');
            $table->timestamps();
            $table->unique(['transfer_id', 'row_number']);
            $table->index(['transfer_id', 'status', 'row_number']);
        });
        Schema::create('product_transfer_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transfer_id')->constrained('product_transfers')->cascadeOnDelete();
            $table->foreignId('row_id')->constrained('product_transfer_rows')->cascadeOnDelete();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->uuid('media_uuid');
            $table->uuid('product_uuid');
            $table->char('checksum', 64);
            $table->string('status', 12)->default('pending');
            $table->timestamp('dispatched_at')->nullable();
            $table->string('failure_message')->nullable();
            $table->timestamps();
            $table->unique(['transfer_id', 'media_uuid']);
            $table->index(['transfer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_transfer_media');
        Schema::dropIfExists('product_transfer_rows');
        Schema::dropIfExists('product_transfers');
    }
};
