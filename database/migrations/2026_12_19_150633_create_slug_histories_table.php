<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slug_histories', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20);
            $table->unsignedBigInteger('record_id');
            $table->string('slug', 180);
            $table->timestamps();
            $table->unique(['kind', 'slug']);
            $table->index(['kind', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_histories');
    }
};
