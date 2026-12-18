<?php

namespace Modules\Salons\Services;

use App\Models\User;
use App\Support\Authorization;
use Illuminate\Support\Facades\DB;
use Modules\Salons\Contracts\CurrentSalon;
use Modules\Salons\Exceptions\SalonActionNotAllowed;
use Modules\Salons\Repositories\Contracts\SalonRepository;
use Modules\Salons\Support\SalonRoles;

/**
 * The rules for the people who sign in to a salon: who may change whom,
 * and what keeps a salon from losing its last owner.
 */
class TeamService
{
    public function __construct(
        private readonly SalonRepository $salons,
        private readonly CurrentSalon $current,
    ) {}

    /**
     * Whether the actor holds the permission and the member works in the
     * salon the actor works in. Platform accounts are never managed from a
     * salon, even if an older setup attached one.
     */
    public function canManage(User $actor, User $member, string $permission): bool
    {
        $salonId = $this->current->id();

        return $salonId !== null
            && $actor->can($permission)
            && $this->salons->idForMember($member->id) === $salonId
            && ! $member->hasAnyRole([Authorization::SUPER_ADMIN, Authorization::ADMIN]);
    }

    /**
     * The salon role of the member, if they have one.
     */
    public function roleOf(User $member): ?string
    {
        return SalonRoles::highest($member->getRoleNames()->all());
    }

    /**
     * The owner creates the account, so its email counts as verified: the
     * new person can sign in straight away with the password they were given.
     *
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function create(int $salonId, array $data): User
    {
        return DB::transaction(function () use ($salonId, $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$data['role']]);

            $this->salons->addMember($salonId, $user->id);

            return $user;
        });
    }

    /**
     * An empty password keeps the current one. Nobody changes their own
     * role, so an owner can't lock themselves out.
     *
     * @param  array{name: string, email: string, password?: string|null, role: string}  $data
     *
     * @throws SalonActionNotAllowed
     */
    public function update(int $salonId, User $member, array $data, User $actor): User
    {
        $changeRole = ! $actor->is($member) && $this->roleOf($member) !== $data['role'];

        if ($changeRole && $this->isLastOwner($salonId, $member)) {
            throw SalonActionNotAllowed::lastOwner();
        }

        return DB::transaction(function () use ($member, $data, $changeRole) {
            $member->fill([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            if (! empty($data['password'])) {
                $member->password = $data['password'];
            }

            $member->save();

            if ($changeRole) {
                // Keep roles from outside the salon, swap the salon role.
                $member->syncRoles([
                    ...$member->getRoleNames()->reject(fn (string $role) => in_array($role, SalonRoles::ALL, true))->values()->all(),
                    $data['role'],
                ]);
            }

            return $member;
        });
    }

    /**
     * Removing someone from the team deletes their account: an account
     * belongs to one salon and has nothing to do without it.
     *
     * @throws SalonActionNotAllowed
     */
    public function remove(int $salonId, User $member, User $actor): void
    {
        if ($actor->is($member)) {
            throw SalonActionNotAllowed::removeSelf();
        }

        if ($this->isLastOwner($salonId, $member)) {
            throw SalonActionNotAllowed::lastOwner();
        }

        $member->delete();
    }

    private function isLastOwner(int $salonId, User $member): bool
    {
        return $member->hasRole(SalonRoles::OWNER)
            && $this->salons->countMembersWithRole($salonId, SalonRoles::OWNER) <= 1;
    }
}
