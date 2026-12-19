<?php

namespace Modules\Catalog\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Catalog\Models\Service;

/**
 * Give the salon with forSalon(): Catalog does not use the Salons module's
 * classes, so there is no default salon.
 *
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Cắt tóc', 'Gội đầu', 'Nhuộm tóc', 'Sơn gel', 'Massage', 'Chăm sóc da mặt'])
                .' '.fake()->unique()->numerify('###'),
            'category' => fake()->randomElement(['Tóc', 'Nail', 'Spa']),
            'duration_minutes' => fake()->randomElement([15, 30, 45, 60, 90, 120]),
            // Whole dong, rounded to 10,000 like real price lists.
            'price' => fake()->numberBetween(5, 150) * 10000,
            'description' => null,
            'is_active' => true,
        ];
    }

    public function forSalon(int $salonId): static
    {
        return $this->state(['salon_id' => $salonId]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
