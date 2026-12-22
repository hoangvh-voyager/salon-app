<?php

namespace Modules\Audit\Providers;

use App\Modules\ModuleServiceProvider;
use App\Support\Dashboard\DashboardWidgets;
use Illuminate\Support\Facades\Event;
use Modules\Audit\Dashboard\AuditDashboard;
use Modules\Audit\Repositories\Contracts\AuditLogRepository;
use Modules\Audit\Repositories\EloquentAuditLogRepository;
use Modules\Audit\Services\AuditRecorder;

class AuditServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Audit';

    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        AuditLogRepository::class => EloquentAuditLogRepository::class,
    ];

    /**
     * @var list<class-string<DashboardWidgets>>
     */
    protected array $dashboard = [
        AuditDashboard::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Event::listen(
            ['eloquent.created: *', 'eloquent.updated: *', 'eloquent.deleting: *', 'eloquent.deleted: *'],
            [AuditRecorder::class, 'handle'],
        );
    }
}
