<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_file_cleanups', function (Blueprint $table): void {
            $table->id();
            $table->string('disk', 32);
            $table->string('path', 1024);
            $table->char('fingerprint', 64)->unique();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_file_cleanups');
    }
};
