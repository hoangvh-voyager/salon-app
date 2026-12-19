<?php

namespace Modules\Salons\Models;

use App\Contracts\Auditable;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Salons\Factories\SalonFactory;

/**
 * One salon, spa or nail shop. Everything a shop owns (branches, services,
 * staff) points back to its salon, so each salon only sees its own data.
 *
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $address
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'phone', 'address', 'is_active'])]
#[UseFactory(SalonFactory::class)]
class Salon extends Model implements Auditable
{
    /** @use HasFactory<SalonFactory> */
    use HasFactory;

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Accounts that work in this salon.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'salon_user')->withTimestamps();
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
        return $this->id;
    }
}
