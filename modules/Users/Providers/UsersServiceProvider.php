<?php

namespace Modules\Users\Providers;

use App\Models\User;
use App\Modules\ModuleServiceProvider;
use App\Support\Dashboard\DashboardWidgets;
use Modules\Users\Dashboard\UsersDashboard;
use Modules\Users\Policies\UserPolicy;
use Modules\Users\Repositories\Contracts\UserRepository;
use Modules\Users\Repositories\EloquentUserRepository;

class UsersServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Users';

    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        UserRepository::class => EloquentUserRepository::class,
    ];

    /**
     * @var list<class-string<DashboardWidgets>>
     */
    protected array $dashboard = [
        UsersDashboard::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        User::class => UserPolicy::class,
    ];
}
