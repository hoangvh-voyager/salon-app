<?php

namespace Modules\Users\Repositories\Contracts;

use App\Core\Repositories\Contracts\Repository;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @extends Repository<User>
 */
interface UserRepository extends Repository
{
    /**
     * Users for the admin table, filtered and sorted.
     *
     * @param  array{search: string, role: string, sort: string, direction: 'asc'|'desc'}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator;

    public function countWithRole(string $role): int;

    /**
     * Every account, the ones with an unverified email, and how many joined
     * since the given time.
     *
     * @return array{total: int, unverified: int, added: int}
     */
    public function dashboardCounts(CarbonInterface $since): array;

    /**
     * The newest accounts, with their roles loaded.
     *
     * @return list<User>
     */
    public function newest(int $limit): array;

    /**
     * Accounts per role name, most first. Accounts with no role are left out.
     *
     * @return array<string, int>
     */
    public function countPerRole(): array;
}
