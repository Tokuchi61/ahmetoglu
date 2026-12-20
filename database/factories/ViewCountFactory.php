<?php

namespace Database\Factories;

use App\Models\ViewCount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ViewCount> */
class ViewCountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'method' => 'GET',
            'url' => '/',
            'route_name' => 'home',
            'browser' => 'Chrome',
            'platform' => 'Windows',
            'extra_attributes' => [
                'visitor_hash' => hash('sha256', fake()->uuid()),
                'device_type' => 'desktop',
                'response_ms' => 100,
            ],
        ];
    }
}
