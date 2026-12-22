<?php

namespace Modules\Salons\Repositories;

use App\Core\Repositories\EloquentRepository;
use App\Models\User;
use App\Support\Authorization;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Salons\Models\Salon;
use Modules\Salons\Repositories\Contracts\SalonRepository;

/**
 * @extends EloquentRepository<Salon>
 */
class EloquentSalonRepository extends EloquentRepository implements SalonRepository
{
    protected string $model = Salon::class;

    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->withCount(['branches', 'members'])
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['search']).'%';

                $query->where(fn (Builder $q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function idForMember(int $userId): ?int
    {
        $id = DB::table('salon_user')->where('user_id', $userId)->value('salon_id');

        return $id === null ? null : (int) $id;
    }

    public function memberIds(Salon $salon): array
    {
        /** @var list<int> $ids */
        $ids = DB::table('salon_user')
            ->where('salon_id', $salon->id)
            ->orderBy('user_id')
            ->pluck('user_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        return $ids;
    }

    public function memberOptions(?Salon $salon): array
    {
        /** @var list<array{id: int, name: string, email: string}> $options */
        $options = User::query()
            ->whereDoesntHave('roles', fn (Builder $q) => $q->whereIn('name', [Authorization::SUPER_ADMIN, Authorization::ADMIN]))
            ->whereNotExists(function ($q) use ($salon) {
                $q->select(DB::raw(1))
                    ->from('salon_user')
                    ->whereColumn('salon_user.user_id', 'users.id')
                    ->when($salon !== null, fn ($q) => $q->where('salon_user.salon_id', '!=', $salon?->id));
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
            ->values()
            ->all();

        return $options;
    }

    public function syncMembers(Salon $salon, array $userIds): void
    {
        $salon->members()->sync($userIds);
    }

    public function paginateMembers(int $salonId, array $filters, int $perPage): LengthAwarePaginator
    {
        return User::query()
            ->with('roles')
            ->whereIn('users.id', DB::table('salon_user')->where('salon_id', $salonId)->select('user_id'))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['search']).'%';

                $query->where(fn (Builder $q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countMembersWithRole(int $salonId, string $role): int
    {
        return User::query()
            ->whereIn('users.id', DB::table('salon_user')->where('salon_id', $salonId)->select('user_id'))
            ->whereHas('roles', fn (Builder $q) => $q->where('name', $role))
            ->count();
    }

    public function addMember(int $salonId, int $userId): void
    {
        DB::table('salon_user')->insert([
            'salon_id' => $salonId,
            'user_id' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function memberCounts(int $salonId, CarbonInterface $since): array
    {
        $members = DB::table('salon_user')->where('salon_id', $salonId);

        return [
            'total' => (clone $members)->count(),
            'added' => (clone $members)->where('created_at', '>=', $since)->count(),
        ];
    }

    public function platformOverview(): array
    {
        /** @var list<array{name: string, branches: int, members: int}> $rows */
        $rows = $this->query()
            ->withCount(['branches', 'members'])
            ->orderByDesc('members_count')
            ->orderBy('name')
            ->get()
            ->map(fn (Salon $salon): array => [
                'name' => $salon->name,
                'branches' => (int) $salon->getAttribute('branches_count'),
                'members' => (int) $salon->getAttribute('members_count'),
            ])
            ->values()
            ->all();

        return $rows;
    }

    public function countAddedSince(CarbonInterface $since): int
    {
        return $this->query()->where('created_at', '>=', $since)->count();
    }
}
