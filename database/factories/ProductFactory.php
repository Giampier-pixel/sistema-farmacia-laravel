<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'            => $this->faker->word() . ' ' . $this->faker->numerify('###mg'),
            'batch_no'        => $this->faker->bothify('BATCH-####'),
            'qty'             => $this->faker->numberBetween(10, 200),
            'price_one_piece' => number_format($this->faker->randomFloat(2, 1, 50), 2),
            'mrp'             => number_format($this->faker->randomFloat(2, 2, 60), 2),
            'discount'        => '0',
            'tax'             => '0',
            'price'           => number_format($this->faker->randomFloat(2, 10, 200), 2),
        ];
    }
}
