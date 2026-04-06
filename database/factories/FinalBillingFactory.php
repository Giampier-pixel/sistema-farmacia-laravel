<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FinalBillingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bill_num'      => $this->faker->numerify('#######'),
            'medicine_name' => $this->faker->word() . ' 500mg',
            'quantity'      => $this->faker->numberBetween(1, 10),
            'unitprice'     => number_format($this->faker->randomFloat(2, 5, 100), 2),
            'actualprice'   => number_format($this->faker->randomFloat(2, 5, 100), 2),
            'calcD'         => number_format($this->faker->randomFloat(2, 5, 100), 2),
            'user_id'       => User::factory(),
        ];
    }
}
