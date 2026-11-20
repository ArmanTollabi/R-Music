<?php

namespace Database\Factories;

use App\Models\Category;
use App\Support\Persian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'name' => 'دسته '.Persian::digits(fake()->unique()->numberBetween(1, 9999)),
        ];
    }
}
