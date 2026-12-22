<?php

namespace Modules\Salons\Providers;

use App\Modules\ModuleServiceProvider;
use App\Support\Dashboard\DashboardScope;
use App\Support\Dashboard\DashboardWidgets;
use Modules\Salons\Contracts\CurrentSalon;
use Modules\Salons\Dashboard\SalonDashboardScope;
use Modules\Salons\Dashboard\SalonsDashboard;
use Modules\Salons\Models\Branch;
use Modules\Salons\Models\Salon;
use Modules\Salons\Policies\BranchPolicy;
use Modules\Salons\Policies\SalonPolicy;
use Modules\Salons\Repositories\Contracts\BranchRepository;
use Modules\Salons\Repositories\Contracts\SalonRepository;
use Modules\Salons\Repositories\EloquentBranchRepository;
use Modules\Salons\Repositories\EloquentSalonRepository;
use Modules\Salons\Services\SessionCurrentSalon;

class SalonsServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Salons';

    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        SalonRepository::class => EloquentSalonRepository::class,
        BranchRepository::class => EloquentBranchRepository::class,
        CurrentSalon::class => SessionCurrentSalon::class,
        DashboardScope::class => SalonDashboardScope::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        Salon::class => SalonPolicy::class,
        Branch::class => BranchPolicy::class,
    ];

    /**
     * @var list<class-string<DashboardWidgets>>
     */
    protected array $dashboard = [
        SalonsDashboard::class,
    ];
}
