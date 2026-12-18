<?php

namespace Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Audit\Models\AuditLog;
use Modules\Audit\Repositories\Contracts\AuditLogRepository;
use Modules\Salons\Contracts\CurrentSalon;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLogRepository $logs,
        private readonly CurrentSalon $salon,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('audit.view'), 403);

        $filters = [
            'user_id' => filter_var($request->query('user'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
            'from' => $this->date($request->query('from')),
            'to' => $this->date($request->query('to')),
        ];

        $salonId = $this->salon->id();

        $logs = $salonId === null ? null : $this->logs
            ->paginateForSalon($salonId, $filters, (int) config('admin.per_page'))
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'user' => $log->user_name,
                'event' => $log->event,
                'subject_type' => $log->subject_type,
                'subject_name' => $log->subject_name,
                'changes' => $this->changes($log),
                'created_at' => $log->created_at->toIso8601String(),
            ]);

        return Inertia::render('Audit::audit/index', [
            'salon' => $this->salon->summary(),
            'logs' => $logs,
            'filters' => [
                'user' => $filters['user_id'] === null ? '' : (string) $filters['user_id'],
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'actors' => $salonId === null ? [] : $this->logs->actorsForSalon($salonId),
            'timezone' => (string) config('app.display_timezone'),
        ]);
    }

    /**
     * A Y-m-d date from the query string, or null when it isn't one.
     */
    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && strtotime($value) !== false
            ? $value
            : null;
    }

    /**
     * One row per column: its name and the values before and after. A
     * hidden column, such as the password, has null on both sides.
     *
     * @return list<array{field: string, old: mixed, new: mixed}>
     */
    private function changes(AuditLog $log): array
    {
        $old = $log->old_values ?? [];
        $new = $log->new_values ?? [];

        $rows = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $field) {
            $rows[] = [
                'field' => (string) $field,
                'old' => $old[$field] ?? null,
                'new' => $new[$field] ?? null,
            ];
        }

        return $rows;
    }
}
