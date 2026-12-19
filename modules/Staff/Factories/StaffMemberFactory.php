<?php

namespace Modules\Staff\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Staff\Models\StaffMember;

/**
 * Give the salon with forSalon(), and a branch of that same salon with
 * atBranch(): Staff does not use the Salons module's classes.
 *
 * @extends Factory<StaffMember>
 */
class StaffMemberFactory extends Factory
{
    protected $model = StaffMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => null,
            'name' => fake()->name(),
            'phone' => fake()->numerify('09## ### ###'),
            'email' => fake()->optional()->safeEmail(),
            'position' => StaffMember::TECHNICIAN,
            'hired_on' => fake()->dateTimeBetween('-5 years', '-1 month')->format('Y-m-d'),
            'is_active' => true,
        ];
    }

    public function forSalon(int $salonId): static
    {
        return $this->state(['salon_id' => $salonId]);
    }

    public function atBranch(int $branchId): static
    {
        return $this->state(['branch_id' => $branchId]);
    }

    public function manager(): static
    {
        return $this->state(['position' => StaffMember::MANAGER]);
    }

    public function receptionist(): static
    {
        return $this->state(['position' => StaffMember::RECEPTIONIST]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
