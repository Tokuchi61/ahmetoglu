<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('view_counts', function (Blueprint $table): void {
            $table->id();
            $table->string('method', 10)->nullable();
            $table->text('request')->nullable();
            $table->text('url')->nullable();
            $table->string('route_name')->nullable();
            $table->text('referer')->nullable();
            $table->text('languages')->nullable();
            $table->text('useragent')->nullable();
            $table->text('headers')->nullable();
            $table->string('device')->nullable();
            $table->string('platform')->nullable();
            $table->string('browser')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->nullableMorphs('visitable');
            $table->nullableMorphs('visitor');
            $table->json('geo_raw')->nullable();
            $table->json('extra_attributes')->nullable();
            $table->char('visitor_hash', 64)->nullable();
            $table->string('device_type', 20)->default('other');
            $table->unsignedInteger('response_ms')->default(0);
            $table->timestamps();
            $table->index(['created_at', 'route_name']);
            $table->index(['visitable_type', 'created_at', 'visitable_id'], 'view_counts_content_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('view_counts');
    }
};
