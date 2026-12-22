<?php

namespace Modules\Staff\Repositories\Contracts;

use App\Core\Repositories\Contracts\Repository;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Staff\Models\StaffMember;

/**
 * @extends Repository<StaffMember>
 */
interface StaffMemberRepository extends Repository
{
    /**
     * Staff for the admin table. Each row carries a services_count.
     *
     * @param  array{search: string, position: string, branch: int|null}  $filters
     * @return LengthAwarePaginator<int, StaffMember>
     */
    public function paginateForSalon(int $salonId, array $filters, int $perPage): LengthAwarePaginator;

    /**
     * @return list<int>
     */
    public function serviceIds(StaffMember $member): array;

    /**
     * @param  list<int>  $serviceIds
     */
    public function syncServices(StaffMember $member, array $serviceIds): void;

    /**
     * People working and not, how many were added since the given time, and
     * how many working people have no branch. $branchId narrows to one branch.
     *
     * @return array{active: int, inactive: int, added: int, unassigned: int}
     */
    public function dashboardCounts(int $salonId, ?int $branchId, CarbonInterface $since): array;

    /**
     * People working, per branch id (null: no branch).
     *
     * @return array<int|string, int>
     */
    public function activeCountByBranch(int $salonId): array;

    /**
     * People working, per position.
     *
     * @return array<string, int>
     */
    public function activeCountByPosition(int $salonId, ?int $branchId): array;

    /**
     * Ids of the services at least one working person can do.
     *
     * @return list<int>
     */
    public function coveredServiceIds(int $salonId): array;
}
