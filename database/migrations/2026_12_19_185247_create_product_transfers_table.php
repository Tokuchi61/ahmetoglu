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
            $table->timestamps();
            $table->index(['direction', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_transfers');
    }
};
