<?php

namespace Database\Seeders;

use App\Models\ProductTransfer;
use Illuminate\Database\Seeder;

class ProductTransferSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ProductTransfer::factory()->create([
            'status' => 'completed',
            'direction' => 'import',
            'filename' => 'ornek-urunler.xlsx',
            'path' => 'import/ornek-urunler.xlsx',
            'total_rows' => 1,
            'processed_rows' => 1,
        ]);
    }
}
