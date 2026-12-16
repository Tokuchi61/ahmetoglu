<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('slides', function (Blueprint $table): void {
            $table->id();

            $table->string('title')->nullable();
            $table->string('eyebrow')->nullable();
            $table->text('description')->nullable();
            $table->string('image_alt')->nullable();
            foreach (['primary', 'secondary'] as $button) {
                $table->string($button.'_label')->nullable();
                $table->string($button.'_url', 1024)->nullable();
            }
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_active', 'sort_order']);
        });

        DB::table('slides')->insert([
            'eyebrow' => 'Elektrik Malzemeleri',
            'description' => 'Kablodan aydınlatmaya, şalt ürünlerinden tesisat çözümlerine. Projenizin her bağlantısında Ahmetoğlu yanınızda.',
            'image_alt' => 'Düzenli kablo bağlantıları ve devre kesicilerden oluşan elektrik dağıtım panosu',
            'primary_label' => 'Ürün gruplarını keşfedin',
            'primary_url' => '#kategoriler',
            'secondary_label' => 'Projenizi konuşalım',
            'secondary_url' => '#iletisim',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('slides');
    }
};
