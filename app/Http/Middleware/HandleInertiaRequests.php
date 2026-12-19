<?php

namespace App\Http\Middleware;

use App\Modules\ModuleManager;
use App\Support\Authorization;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'locales' => HandleLocale::supported(),
            'auth' => [
                'user' => $request->user(),
                // Lets the UI hide links the user can't use. The server still
                // checks every request, so this is for display only.
                'roles' => fn () => $request->user()?->getRoleNames() ?? [],
                'permissions' => fn () => $request->user()
                    ? ($request->user()->isSuperAdmin()
                        ? Authorization::allPermissions()
                        : $request->user()->getAllPermissions()->pluck('name'))
                    : [],
            ],
            // Sidebar links of the enabled modules this user may open.
            'navigation' => fn () => app(ModuleManager::class)->navigation($request->user()),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
