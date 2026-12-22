<?php

namespace Modules\Audit\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Modules\Audit\Models\AuditLog;
use Modules\Audit\Repositories\Contracts\AuditLogRepository;

class EloquentAuditLogRepository implements AuditLogRepository
{
    public function paginateForSalon(int $salonId, array $filters, int $perPage): LengthAwarePaginator
    {
        $timezone = (string) config('app.display_timezone');

        return AuditLog::query()
            ->where('salon_id', $salonId)
            ->when($filters['user_id'], fn ($query, int $userId) => $query->where('user_id', $userId))
            ->when($filters['from'], fn ($query, string $from) => $query->where(
                'created_at',
                '>=',
                Carbon::parse($from, $timezone)->startOfDay()->utc(),
            ))
            ->when($filters['to'], fn ($query, string $to) => $query->where(
                'created_at',
                '<=',
                Carbon::parse($to, $timezone)->endOfDay()->utc(),
            ))
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function actorsForSalon(int $salonId): array
    {
        return array_values(AuditLog::query()
            ->where('salon_id', $salonId)
            ->whereNotNull('user_id')
            ->selectRaw('user_id, max(user_name) as user_name')
            ->groupBy('user_id')
            ->orderBy('user_name')
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => (int) $log->user_id,
                'name' => (string) $log->user_name,
            ])
            ->all());
    }

    public function latestForSalon(int $salonId, int $limit): array
    {
        return array_values(AuditLog::query()
            ->where('salon_id', $salonId)
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->all());
    }

    public function timesSince(int $salonId, CarbonInterface $since): array
    {
        return array_values(AuditLog::query()
            ->where('salon_id', $salonId)
            ->where('created_at', '>=', $since)
            ->get(['created_at'])
            ->map(fn (AuditLog $log): CarbonInterface => $log->created_at)
            ->all());
    }
}
