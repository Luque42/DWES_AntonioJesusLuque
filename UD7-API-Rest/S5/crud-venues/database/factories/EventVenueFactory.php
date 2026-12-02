<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EventVenueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Venue ' . $this->faker->unique()->word(),
            'capacity' => $this->faker->numberBetween(50, 5000),
            'city' => $this->faker->city(),
            'country' => $this->faker->country(),
        ];
    }
}
