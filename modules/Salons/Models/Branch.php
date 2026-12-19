<?php

namespace Modules\Salons\Models;

use App\Contracts\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Salons\Factories\BranchFactory;

/**
 * @property int $id
 * @property int $salon_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $address
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['salon_id', 'name', 'phone', 'address', 'is_active'])]
#[UseFactory(BranchFactory::class)]
class Branch extends Model implements Auditable
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Salon, $this>
     */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
