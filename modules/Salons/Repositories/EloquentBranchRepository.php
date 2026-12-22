<?php

namespace Modules\Salons\Repositories;

use App\Core\Repositories\EloquentRepository;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Salons\Models\Branch;
use Modules\Salons\Repositories\Contracts\BranchRepository;

/**
 * @extends EloquentRepository<Branch>
 */
class EloquentBranchRepository extends EloquentRepository implements BranchRepository
{
    protected string $model = Branch::class;

    public function paginateForSalon(int $salonId, array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->where('salon_id', $salonId)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['search']).'%';

                $query->where(fn (Builder $q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('address', 'like', $term));
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function optionsForSalon(int $salonId, bool $activeOnly = false): array
    {
        /** @var list<array{id: int, name: string}> $options */
        $options = $this->query()
            ->where('salon_id', $salonId)
            ->when($activeOnly, fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Branch $branch): array => ['id' => $branch->id, 'name' => $branch->name])
            ->values()
            ->all();

        return $options;
    }

    public function existsInSalon(int $branchId, int $salonId): bool
    {
        return $this->query()->whereKey($branchId)->where('salon_id', $salonId)->exists();
    }

    public function countForSalon(int $salonId): int
    {
        return $this->query()->where('salon_id', $salonId)->count();
    }

    public function dashboardCounts(int $salonId, CarbonInterface $since): array
    {
        $active = $this->query()->where('salon_id', $salonId)->where('is_active', true)->count();

        return [
            'active' => $active,
            'inactive' => $this->countForSalon($salonId) - $active,
            'added' => $this->query()->where('salon_id', $salonId)->where('created_at', '>=', $since)->count(),
        ];
    }
}
