<?php

namespace Modules\Salons\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Salons\Models\Branch;
use Modules\Salons\Models\Salon;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'salon_id' => Salon::factory(),
            'name' => 'Chi nhánh '.fake()->unique()->numerify('###'),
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
