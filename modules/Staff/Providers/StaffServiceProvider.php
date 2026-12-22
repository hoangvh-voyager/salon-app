<?php

namespace Modules\Staff\Providers;

use App\Modules\ModuleServiceProvider;
use App\Support\Dashboard\DashboardWidgets;
use Modules\Staff\Dashboard\StaffDashboard;
use Modules\Staff\Models\StaffMember;
use Modules\Staff\Policies\StaffMemberPolicy;
use Modules\Staff\Repositories\Contracts\StaffMemberRepository;
use Modules\Staff\Repositories\EloquentStaffMemberRepository;

class StaffServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Staff';

    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        StaffMemberRepository::class => EloquentStaffMemberRepository::class,
    ];

    /**
     * @var list<class-string<DashboardWidgets>>
     */
    protected array $dashboard = [
        StaffDashboard::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        StaffMember::class => StaffMemberPolicy::class,
    ];
}
