<?php

namespace Modules\Audit\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Audit\Factories\AuditLogFactory;

/**
 * One change in the activity log. Names are copied in when the entry is
 * written, so the entry still reads right after the user or record is
 * deleted.
 *
 * @property int $id
 * @property int|null $salon_id
 * @property int|null $user_id
 * @property string|null $user_name
 * @property string $event created, updated or deleted
 * @property string $subject_type Short class name, such as "Service".
 * @property int|null $subject_id
 * @property string $subject_name
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string|null $ip_address
 * @property Carbon $created_at
 */
#[Fillable(['salon_id', 'user_id', 'user_name', 'event', 'subject_type', 'subject_id', 'subject_name', 'old_values', 'new_values', 'ip_address'])]
#[UseFactory(AuditLogFactory::class)]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const EVENTS = ['created', 'updated', 'deleted'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
