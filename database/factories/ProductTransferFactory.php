<?php

namespace Database\Factories;

use App\Models\ProductTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductTransfer>
 */
class ProductTransferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'direction' => 'export',
            'format' => 'xlsx',
            'filename' => 'urunler.xlsx',
            'path' => 'export/urunler.xlsx',
        ];
    }
}
