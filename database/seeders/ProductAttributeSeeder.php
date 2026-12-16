<?php

namespace Database\Seeders;

use App\Models\AttributeDefinition;
use Illuminate\Database\Seeder;

class ProductAttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Renk', 'Boy', 'Genişlik', 'Ağırlık', 'Malzeme'] as $index => $name) {
            AttributeDefinition::withTrashed()->firstOrCreate(['name' => $name], ['sort_order' => $index + 1]);
        }
    }
}
