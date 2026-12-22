<?php

namespace Modules\Salons\Contracts;

/**
 * The salon the signed-in user is working in. Other modules use this
 * contract to scope their data to one salon, so they never touch the
 * Salons module's classes directly.
 *
 * A staff account belongs to one salon. A super admin belongs to none and
 * picks the salon to work in from the Salons page.
 */
interface CurrentSalon
{
    /**
     * The current salon's id, or null when the user has no salon yet.
     */
    public function id(): ?int;

    /**
     * @return array{id: int, name: string}|null
     */
    public function summary(): ?array;

    /**
     * Branches of the current salon, for select boxes. With $activeOnly,
     * paused branches are left out.
     *
     * @return list<array{id: int, name: string}>
     */
    public function branchOptions(bool $activeOnly = false): array;

    /**
     * Whether the branch belongs to the current salon.
     */
    public function hasBranch(int $branchId): bool;

    /**
     * Whether the account is a member of the current salon.
     */
    public function hasMember(int $userId): bool;
}
