<?php

namespace Modules\Salons\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Salons\Models\Salon;

/**
 * @extends Factory<Salon>
 */
class SalonFactory extends Factory
{
    protected $model = Salon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Salon '.fake()->unique()->lastName().' '.fake()->firstName(),
            'phone' => fake()->numerify('09## ### ###'),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
