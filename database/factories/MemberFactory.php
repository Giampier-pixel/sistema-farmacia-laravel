<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_id' => $this->faker->bothify('CLI-####'),
            'name'      => $this->faker->name(),
            'mobile'    => $this->faker->numerify('9########'),
            'email'     => $this->faker->safeEmail(),
            'status'    => 'Active',
        ];
    }
}
