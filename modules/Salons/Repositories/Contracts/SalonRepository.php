<?php

namespace Modules\Salons\Repositories\Contracts;

use App\Core\Repositories\Contracts\Repository;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Salons\Models\Salon;

/**
 * @extends Repository<Salon>
 */
interface SalonRepository extends Repository
{
    /**
     * Salons for the admin table, with branch and member counts.
     *
     * @param  array{search: string}  $filters
     * @return LengthAwarePaginator<int, Salon>
     */
    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * The salon this account works in, if any.
     */
    public function idForMember(int $userId): ?int;

    /**
     * @return list<int>
     */
    public function memberIds(Salon $salon): array;

    /**
     * Accounts that can be added to the salon: everyone who doesn't work in
     * another salon yet. Platform accounts (super admins and admins) are
     * left out, because their permissions reach every salon.
     *
     * @return list<array{id: int, name: string, email: string}>
     */
    public function memberOptions(?Salon $salon): array;

    /**
     * @param  list<int>  $userIds
     */
    public function syncMembers(Salon $salon, array $userIds): void;

    /**
     * The accounts of one salon for the team page, with their roles.
     *
     * @param  array{search: string}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateMembers(int $salonId, array $filters, int $perPage): LengthAwarePaginator;

    public function countMembersWithRole(int $salonId, string $role): int;

    public function addMember(int $salonId, int $userId): void;

    /**
     * Accounts of the salon, and how many joined since the given time.
     *
     * @return array{total: int, added: int}
     */
    public function memberCounts(int $salonId, CarbonInterface $since): array;

    /**
     * Every salon with its branch and account counts, most accounts first,
     * for the platform dashboard.
     *
     * @return list<array{name: string, branches: int, members: int}>
     */
    public function platformOverview(): array;

    /**
     * Salons added since the given time.
     */
    public function countAddedSince(CarbonInterface $since): int;
}
