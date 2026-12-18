<?php

namespace Modules\Audit\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Audit\Models\AuditLog;

interface AuditLogRepository
{
    /**
     * Newest first. Dates are whole days in the display time zone.
     *
     * @param  array{user_id: int|null, from: string|null, to: string|null}  $filters
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function paginateForSalon(int $salonId, array $filters, int $perPage): LengthAwarePaginator;

    /**
     * People who have entries in the salon's log, for the filter.
     *
     * @return list<array{id: int, name: string}>
     */
    public function actorsForSalon(int $salonId): array;
}
