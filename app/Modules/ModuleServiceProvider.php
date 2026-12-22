<?php

namespace App\Modules;

use App\Support\Dashboard\Dashboard;
use App\Support\Dashboard\DashboardWidgets;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Base class for a module's own service provider. It only runs while the
 * module is switched on.
 *
 * Fill in $singletons to bind repository contracts to their classes,
 * $policies to register policies and $dashboard to add dashboard widgets;
 * migrations in database/migrations and translations in lang/{locale}.json
 * are loaded for you.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * The module's name, as in its module.json.
     */
    protected string $module;

    /**
     * Contracts and the classes that implement them, bound as singletons.
     *
     * @var array<class-string, class-string>
     */
    public array $singletons = [];

    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [];

    /**
     * The module's parts of the dashboard.
     *
     * @var list<class-string<DashboardWidgets>>
     */
    protected array $dashboard = [];

    public function boot(): void
    {
        $module = $this->app->make(ModuleManager::class)->find($this->module);

        $this->loadMigrationsFrom($module->path('database/migrations'));
        $this->loadJsonTranslationsFrom($module->path('lang'));

        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        foreach ($this->dashboard as $source) {
            $this->app->make(Dashboard::class)->register($source, $this->module);
        }
    }
}
