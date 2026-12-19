<?php

namespace Modules\Audit\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Audit\Models\AuditLog;

/**
 * A price change on a service. Give the salon with forSalon() and the
 * person with by().
 *
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $price = fake()->numberBetween(5, 150) * 10000;

        return [
            'salon_id' => null,
            'user_id' => null,
            'user_name' => fake()->name(),
            'event' => 'updated',
            'subject_type' => 'Service',
            'subject_id' => fake()->numberBetween(1, 1000),
            'subject_name' => fake()->randomElement(['Cắt tóc nữ', 'Sơn gel tay', 'Massage body']),
            'old_values' => ['price' => $price],
            'new_values' => ['price' => $price + 20000],
            'ip_address' => fake()->ipv4(),
        ];
    }

    public function forSalon(int $salonId): static
    {
        return $this->state(['salon_id' => $salonId]);
    }

    public function by(User $user): static
    {
        return $this->state(['user_id' => $user->id, 'user_name' => $user->name]);
    }
}
