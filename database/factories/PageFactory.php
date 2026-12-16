<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'slug' => fake()->unique()->slug(3),
            'content' => '<p>'.fake()->paragraph().'</p>',
            'is_active' => false,
            'show_in_menu' => false,
            'show_in_footer' => false,
            'meta_title' => null,
            'meta_description' => null,
        ];
    }
}
