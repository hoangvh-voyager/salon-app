<?php

namespace Modules\Salons\Repositories\Contracts;

use App\Core\Repositories\Contracts\Repository;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Salons\Models\Branch;

/**
 * @extends Repository<Branch>
 */
interface BranchRepository extends Repository
{
    /**
     * @param  array{search: string}  $filters
     * @return LengthAwarePaginator<int, Branch>
     */
    public function paginateForSalon(int $salonId, array $filters, int $perPage): LengthAwarePaginator;

    /**
     * @return list<array{id: int, name: string}>
     */
    public function optionsForSalon(int $salonId, bool $activeOnly = false): array;

    public function existsInSalon(int $branchId, int $salonId): bool;

    public function countForSalon(int $salonId): int;

    /**
     * Branches open and paused, and how many were added since the given time.
     *
     * @return array{active: int, inactive: int, added: int}
     */
    public function dashboardCounts(int $salonId, CarbonInterface $since): array;
}
