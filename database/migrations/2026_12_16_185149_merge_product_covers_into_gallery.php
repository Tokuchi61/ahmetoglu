<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('media')->where('model_type', Product::class)->where('collection_name', 'cover')
            ->update(['collection_name' => 'gallery', 'order_column' => 0]);
    }

    public function down(): void
    {
        $gallery = DB::table('media')->where('model_type', Product::class)->where('collection_name', 'gallery');
        foreach ((clone $gallery)->distinct()->pluck('model_id') as $productId) {
            $first = (clone $gallery)->where('model_id', $productId)->orderBy('order_column')->orderBy('id')->value('id');
            DB::table('media')->where('id', $first)->update(['collection_name' => 'cover']);
        }
    }
};
