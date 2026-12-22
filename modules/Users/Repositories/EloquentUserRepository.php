<?php

namespace Modules\Users\Repositories;

use App\Core\Repositories\EloquentRepository;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Users\Repositories\Contracts\UserRepository;

/**
 * @extends EloquentRepository<User>
 */
class EloquentUserRepository extends EloquentRepository implements UserRepository
{
    protected string $model = User::class;

    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->with('roles:id,name')
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['search']).'%';

                $query->where(fn (Builder $q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->when($filters['role'] !== '', fn (Builder $query) => $query->role($filters['role']))
            ->orderBy($filters['sort'], $filters['direction'])
            ->orderBy('id', $filters['direction'])
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countWithRole(string $role): int
    {
        return $this->query()->role($role)->count();
    }

    public function dashboardCounts(CarbonInterface $since): array
    {
        return [
            'total' => $this->query()->count(),
            'unverified' => $this->query()->whereNull('email_verified_at')->count(),
            'added' => $this->query()->where('created_at', '>=', $since)->count(),
        ];
    }

    public function newest(int $limit): array
    {
        return array_values($this->query()->with('roles:id,name')->latest()->latest('id')->limit($limit)->get()->all());
    }

    public function countPerRole(): array
    {
        /** @var array<string, int> $counts */
        $counts = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->selectRaw('roles.name as name, count(*) as aggregate')
            ->groupBy('roles.name')
            ->orderByDesc('aggregate')
            ->orderBy('roles.name')
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) ($row->name ?? '') => (int) ($row->aggregate ?? 0)])
            ->all();

        return $counts;
    }
}
