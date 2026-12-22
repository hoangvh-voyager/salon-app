<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Dashboard\Dashboard;
use App\Support\Dashboard\DashboardContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The dashboard draws whatever the modules that are on give it (see
 * App\Support\Dashboard). It only reads the filters from the query string.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, Dashboard $dashboard): Response
    {
        /** @var User $user */
        $user = $request->user();

        $range = (int) $request->query('range', (string) DashboardContext::DEFAULT_RANGE);
        $range = in_array($range, DashboardContext::RANGES, true) ? $range : DashboardContext::DEFAULT_RANGE;

        $scope = $dashboard->scope();
        $label = $scope?->label();
        $branches = $scope !== null && $label !== null ? $scope->branches() : [];

        $branch = filter_var($request->query('branch'), FILTER_VALIDATE_INT);
        $branch = is_int($branch) && in_array($branch, array_column($branches, 'id'), true) ? $branch : null;

        $context = new DashboardContext($user, $range, $branch, (string) config('app.display_timezone'));

        return Inertia::render('dashboard', [
            'scope' => $label === null ? null : ['label' => $label, 'branches' => $branches],
            'filters' => ['range' => $range, 'branch' => $branch],
            'ranges' => DashboardContext::RANGES,
            'widgets' => $dashboard->widgets($context),
            // The page words its greeting and "5 minutes ago" from these, so the
            // server render and the browser agree.
            'now' => now()->toIso8601String(),
            'timezone' => $context->timezone,
        ]);
    }
}
