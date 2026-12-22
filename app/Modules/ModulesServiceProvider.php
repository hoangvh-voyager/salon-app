<?php

namespace App\Modules;

use App\Modules\Console\DisableModuleCommand;
use App\Modules\Console\EnableModuleCommand;
use App\Modules\Console\ListModulesCommand;
use App\Modules\Console\MakeModuleCommand;
use App\Modules\Http\Middleware\EnsureModuleIsEnabled;
use App\Support\Dashboard\Dashboard;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\FileViewFinder;

/**
 * Boots the module system: registers the service providers of enabled
 * modules, loads every module's routes behind a check that the module is
 * on, and lets Inertia find each module's React pages.
 */
class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Dashboard::class);

        $this->app->singleton(ModuleManager::class, fn ($app) => new ModuleManager(
            $app->make(Filesystem::class),
            (string) $app['config']->get('modules.path'),
            (string) $app['config']->get('modules.statuses'),
            array_values(array_map(strval(...), (array) $app['config']->get('modules.disabled', []))),
        ));

        foreach ($this->app->make(ModuleManager::class)->enabled() as $module) {
            foreach ($module->providers as $provider) {
                $this->app->register($provider);
            }
        }
    }

    public function boot(Router $router): void
    {
        $modules = $this->app->make(ModuleManager::class);

        $router->aliasMiddleware('module', EnsureModuleIsEnabled::class);

        // Pages are named "Users::users/index" and live in
        // modules/Users/resources/js/pages/users/index.tsx.
        $this->app->extend('inertia.view-finder', function (FileViewFinder $finder) use ($modules) {
            foreach ($modules->all() as $module) {
                $finder->addNamespace($module->name, $module->path('resources/js/pages'));
            }

            return $finder;
        });

        $this->loadModuleRoutes($modules);

        if ($this->app->runningInConsole()) {
            $this->commands([
                ListModulesCommand::class,
                EnableModuleCommand::class,
                DisableModuleCommand::class,
                MakeModuleCommand::class,
            ]);
        }
    }

    /**
     * Routes of every module are registered, also when the module is off,
     * so URLs and the generated TypeScript route helpers stay the same.
     * The "module" middleware answers 404 while the module is off.
     */
    private function loadModuleRoutes(ModuleManager $modules): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        foreach ($modules->all() as $module) {
            $routes = $module->path('routes/web.php');

            if (file_exists($routes)) {
                Route::middleware(['web', 'module:'.$module->name])->group($routes);
            }
        }
    }
}
