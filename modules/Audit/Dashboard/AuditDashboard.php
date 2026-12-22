<?php

namespace Modules\Audit\Dashboard;

use App\Support\Dashboard\DashboardContext;
use App\Support\Dashboard\DashboardWidgets;
use App\Support\Dashboard\Widget;
use Modules\Audit\Models\AuditLog;
use Modules\Audit\Repositories\Contracts\AuditLogRepository;
use Modules\Salons\Contracts\CurrentSalon;

/**
 * How busy the salon's admin has been, from the activity log.
 */
class AuditDashboard implements DashboardWidgets
{
    private const TONES = ['created' => 'success', 'updated' => 'neutral', 'deleted' => 'destructive'];

    private const EVENTS = ['created' => 'Added', 'updated' => 'Changed', 'deleted' => 'Deleted'];

    public function __construct(
        private readonly CurrentSalon $salon,
        private readonly AuditLogRepository $logs,
    ) {}

    public function widgets(DashboardContext $context): array
    {
        $salonId = $this->salon->id();

        if ($salonId === null || ! $context->user->can('audit.view')) {
            return [];
        }

        $perDay = array_fill_keys($context->days(), 0);

        foreach ($this->logs->timesSince($salonId, $context->from()) as $time) {
            $day = $time->copy()->setTimezone($context->timezone)->toDateString();

            if (isset($perDay[$day])) {
                $perDay[$day]++;
            }
        }

        $index = route('admin.audit.index');

        return [
            Widget::timeseries(
                key: 'audit.activity',
                order: 10,
                title: __('Changes in your salon'),
                description: __('Every add, change and delete in the admin, per day.'),
                points: array_map(fn (string $date, int $value) => compact('date', 'value'), array_keys($perDay), array_values($perDay)),
                href: $index,
            ),
            Widget::list(
                key: 'audit.latest',
                order: 20,
                title: __('Latest changes'),
                items: array_map(fn (AuditLog $log) => [
                    'id' => $log->id,
                    'title' => $log->subject_name,
                    'subtitle' => __(':type by :person', [
                        'type' => __($log->subject_type),
                        'person' => $log->user_name ?? __('Someone'),
                    ]),
                    'badge' => [
                        'label' => __(self::EVENTS[$log->event] ?? 'Changed'),
                        'tone' => self::TONES[$log->event] ?? 'neutral',
                    ],
                    'at' => $log->created_at->toIso8601String(),
                ], $this->logs->latestForSalon($salonId, 6)),
                empty: __('Nothing in the log yet'),
                href: $index,
            ),
        ];
    }
}
