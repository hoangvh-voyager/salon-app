<?php

namespace Modules\Catalog\Providers;

use App\Modules\ModuleServiceProvider;
use App\Support\Dashboard\DashboardWidgets;
use Modules\Catalog\Contracts\ServiceDirectory;
use Modules\Catalog\Dashboard\CatalogDashboard;
use Modules\Catalog\Models\Service;
use Modules\Catalog\Policies\ServicePolicy;
use Modules\Catalog\Repositories\Contracts\ServiceRepository;
use Modules\Catalog\Repositories\EloquentServiceRepository;

class CatalogServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Catalog';

    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        ServiceRepository::class => EloquentServiceRepository::class,
        ServiceDirectory::class => EloquentServiceRepository::class,
    ];

    /**
     * @var list<class-string<DashboardWidgets>>
     */
    protected array $dashboard = [
        CatalogDashboard::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        Service::class => ServicePolicy::class,
    ];
}
