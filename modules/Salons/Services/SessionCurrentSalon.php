<?php

namespace Modules\Salons\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Modules\Salons\Contracts\CurrentSalon;
use Modules\Salons\Models\Salon;
use Modules\Salons\Repositories\Contracts\BranchRepository;
use Modules\Salons\Repositories\Contracts\SalonRepository;

/**
 * Staff accounts work in the salon they belong to. A super admin belongs to
 * no salon and works in the one they picked, kept in the session.
 *
 * Nothing is cached on the object: it is a singleton, and the signed-in
 * user can change between requests in the same process.
 */
class SessionCurrentSalon implements CurrentSalon
{
    public const SESSION_KEY = 'salons.current';

    public function __construct(
        private readonly SalonRepository $salons,
        private readonly BranchRepository $branches,
    ) {}

    public function id(): ?int
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        $memberOf = $this->salons->idForMember($user->id);

        if ($memberOf !== null || ! $user->isSuperAdmin()) {
            return $memberOf === null ? null : $this->activeId($memberOf);
        }

        $selected = session(self::SESSION_KEY);

        if (! is_numeric($selected)) {
            return null;
        }

        return $this->activeId((int) $selected);
    }

    /**
     * Nobody works in a switched-off salon: its people see the "no salon"
     * state until the platform switches it back on.
     */
    private function activeId(int $salonId): ?int
    {
        $salon = $this->salons->find($salonId);

        return $salon instanceof Salon && $salon->is_active ? $salon->id : null;
    }

    public function summary(): ?array
    {
        $id = $this->id();
        $salon = $id === null ? null : $this->salons->find($id);

        return $salon instanceof Salon ? ['id' => $salon->id, 'name' => $salon->name] : null;
    }

    public function branchOptions(bool $activeOnly = false): array
    {
        $id = $this->id();

        return $id === null ? [] : $this->branches->optionsForSalon($id, $activeOnly);
    }

    public function hasBranch(int $branchId): bool
    {
        $id = $this->id();

        return $id !== null && $this->branches->existsInSalon($branchId, $id);
    }

    public function hasMember(int $userId): bool
    {
        $id = $this->id();

        return $id !== null && $this->salons->idForMember($userId) === $id;
    }

    /**
     * Makes the signed-in super admin work in this salon.
     */
    public function select(Salon $salon): void
    {
        session()->put(self::SESSION_KEY, $salon->id);
    }
}
