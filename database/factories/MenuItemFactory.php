<?php

namespace Database\Factories;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    public function definition(): array
    {
        return [
            'menu_category_id' => MenuCategory::factory(),
            'name' => fake()->unique()->words(2, true),
            'slug' => fake()->unique()->slug(3),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 2, 15),
            'stock' => fake()->numberBetween(5, 40),
            'is_available' => true,
            'allergens' => [],
            'prep_minutes' => fake()->numberBetween(5, 20),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn (): array => ['stock' => 0]);
    }
}
