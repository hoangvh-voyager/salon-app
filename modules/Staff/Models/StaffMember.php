<?php

namespace Modules\Staff\Models;

use App\Contracts\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Staff\Factories\StaffMemberFactory;

/**
 * Someone who works in a salon. Not every staff member signs in, so this is
 * a profile of its own and not a user account.
 *
 * @property int $id
 * @property int $salon_id
 * @property int|null $branch_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string $position
 * @property Carbon|null $hired_on
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['salon_id', 'branch_id', 'name', 'phone', 'email', 'position', 'hired_on', 'is_active'])]
#[UseFactory(StaffMemberFactory::class)]
class StaffMember extends Model implements Auditable
{
    /** @use HasFactory<StaffMemberFactory> */
    use HasFactory;

    public const MANAGER = 'manager';

    public const RECEPTIONIST = 'receptionist';

    public const TECHNICIAN = 'technician';

    /**
     * @var list<string>
     */
    public const POSITIONS = [self::MANAGER, self::RECEPTIONIST, self::TECHNICIAN];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'hired_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function auditName(): string
    {
        return $this->name;
    }

    public function auditSalonId(): ?int
    {
        return $this->salon_id;
    }
}
