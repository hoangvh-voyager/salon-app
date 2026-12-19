<?php

namespace Modules\Audit\Providers;

use App\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;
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

    public function boot(): void
    {
        parent::boot();

        Event::listen(
            ['eloquent.created: *', 'eloquent.updated: *', 'eloquent.deleting: *', 'eloquent.deleted: *'],
            [AuditRecorder::class, 'handle'],
        );
    }
}
