<?php

namespace Modules\Staff\Repositories;

use App\Core\Repositories\EloquentRepository;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Staff\Models\StaffMember;
use Modules\Staff\Repositories\Contracts\StaffMemberRepository;

/**
 * @extends EloquentRepository<StaffMember>
 */
class EloquentStaffMemberRepository extends EloquentRepository implements StaffMemberRepository
{
    private const PIVOT = 'staff_member_service';

    protected string $model = StaffMember::class;

    public function paginateForSalon(int $salonId, array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->select('staff_members.*')
            ->selectSub(
                DB::table(self::PIVOT)
                    ->selectRaw('count(*)')
                    ->whereColumn(self::PIVOT.'.staff_member_id', 'staff_members.id'),
                'services_count',
            )
            ->where('salon_id', $salonId)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['search']).'%';

                $query->where(fn (Builder $q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->when($filters['position'] !== '', fn (Builder $query) => $query->where('position', $filters['position']))
            ->when($filters['branch'] !== null, fn (Builder $query) => $query->where('branch_id', $filters['branch']))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function serviceIds(StaffMember $member): array
    {
        /** @var list<int> $ids */
        $ids = DB::table(self::PIVOT)
            ->where('staff_member_id', $member->id)
            ->orderBy('service_id')
            ->pluck('service_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        return $ids;
    }

    public function syncServices(StaffMember $member, array $serviceIds): void
    {
        DB::table(self::PIVOT)->where('staff_member_id', $member->id)->delete();

        DB::table(self::PIVOT)->insert(array_map(
            fn (int $serviceId): array => ['staff_member_id' => $member->id, 'service_id' => $serviceId],
            array_values(array_unique($serviceIds)),
        ));
    }

    public function dashboardCounts(int $salonId, ?int $branchId, CarbonInterface $since): array
    {
        $scoped = fn () => $this->query()
            ->where('salon_id', $salonId)
            ->when($branchId !== null, fn (Builder $q) => $q->where('branch_id', $branchId));

        $active = $scoped()->where('is_active', true)->count();

        return [
            'active' => $active,
            'inactive' => $scoped()->count() - $active,
            'added' => $scoped()->where('created_at', '>=', $since)->count(),
            'unassigned' => $branchId === null
                ? $this->query()->where('salon_id', $salonId)->where('is_active', true)->whereNull('branch_id')->count()
                : 0,
        ];
    }

    public function activeCountByBranch(int $salonId): array
    {
        /** @var array<int|string, int> $counts */
        $counts = $this->query()
            ->where('salon_id', $salonId)
            ->where('is_active', true)
            ->selectRaw('branch_id, count(*) as aggregate')
            ->groupBy('branch_id')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (isset($row->branch_id) ? (int) $row->branch_id : 'none') => (int) ($row->aggregate ?? 0),
            ])
            ->all();

        return $counts;
    }

    public function activeCountByPosition(int $salonId, ?int $branchId): array
    {
        /** @var array<string, int> $counts */
        $counts = $this->query()
            ->where('salon_id', $salonId)
            ->where('is_active', true)
            ->when($branchId !== null, fn (Builder $q) => $q->where('branch_id', $branchId))
            ->selectRaw('position, count(*) as aggregate')
            ->groupBy('position')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) ($row->position ?? '') => (int) ($row->aggregate ?? 0)])
            ->all();

        return $counts;
    }

    public function coveredServiceIds(int $salonId): array
    {
        /** @var list<int> $ids */
        $ids = DB::table('staff_member_service')
            ->join('staff_members', 'staff_members.id', '=', 'staff_member_service.staff_member_id')
            ->where('staff_members.salon_id', $salonId)
            ->where('staff_members.is_active', true)
            ->distinct()
            ->pluck('staff_member_service.service_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        return $ids;
    }
}
