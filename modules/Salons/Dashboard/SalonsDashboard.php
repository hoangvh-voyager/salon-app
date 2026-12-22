<?php

namespace Modules\Salons\Dashboard;

use App\Support\Dashboard\DashboardContext;
use App\Support\Dashboard\DashboardWidgets;
use App\Support\Dashboard\Widget;
use Modules\Salons\Contracts\CurrentSalon;
use Modules\Salons\Repositories\Contracts\BranchRepository;
use Modules\Salons\Repositories\Contracts\SalonRepository;
use Modules\Salons\Support\SalonRoles;

/**
 * Branches and accounts of the current salon; for platform accounts, an
 * overview of every salon. Also holds the tiles for figures that later
 * modules (appointments, payments) will fill in.
 */
class SalonsDashboard implements DashboardWidgets
{
    public function __construct(
        private readonly CurrentSalon $salon,
        private readonly SalonRepository $salons,
        private readonly BranchRepository $branches,
    ) {}

    public function widgets(DashboardContext $context): array
    {
        $user = $context->user;
        $salonId = $this->salon->id();
        $widgets = [];

        if ($salonId !== null && $user->hasAnyRole(SalonRoles::ALL)) {
            $widgets[] = Widget::placeholder('appointments.today', 50, __('Appointments today'), __('Shows once appointments are on.'));
            $widgets[] = Widget::placeholder('payments.today', 60, __('Revenue today'), __('Shows once payments are on.'));
        }

        if ($salonId !== null && $user->can('branches.view')) {
            $counts = $this->branches->dashboardCounts($salonId, $context->from());
            $widgets[] = Widget::stat(
                key: 'salons.branches',
                order: 30,
                label: __('Branches open'),
                value: $counts['active'],
                hint: $counts['inactive'] > 0 ? (string) __(':count paused', ['count' => $counts['inactive']]) : null,
                delta: $counts['added'],
                href: route('admin.branches.index'),
            );

            if ($user->can('branches.create')) {
                $widgets[] = Widget::task('salons.first-branch', 10, __('Add your first branch'), $counts['active'] + $counts['inactive'] > 0, route('admin.branches.create'));
                $widgets[] = Widget::action('salons.new-branch', 30, __('New branch'), route('admin.branches.create'), 'map-pin');
            }
        }

        if ($salonId !== null && $user->can('team.view')) {
            $members = $this->salons->memberCounts($salonId, $context->from());
            $widgets[] = Widget::stat(
                key: 'salons.team',
                order: 40,
                label: __('Sign-in accounts'),
                value: $members['total'],
                delta: $members['added'],
                href: route('admin.team.index'),
            );

            if ($user->can('team.create')) {
                $widgets[] = Widget::task('salons.invite', 40, __('Give your team their own sign-in'), $members['total'] > 1, route('admin.team.create'));
            }
        }

        if ($user->can('salons.view')) {
            $overview = $this->salons->platformOverview();
            $widgets[] = Widget::stat(
                key: 'salons.count',
                order: 10,
                label: __('Salons'),
                value: count($overview),
                delta: $this->salons->countAddedSince($context->from()),
                href: route('admin.salons.index'),
            );
            $widgets[] = Widget::stat('salons.all-branches', 20, __('Branches'), array_sum(array_column($overview, 'branches')));
            $widgets[] = Widget::stat('salons.all-members', 30, __('Salon accounts'), array_sum(array_column($overview, 'members')));
            $widgets[] = Widget::breakdown(
                key: 'salons.members-per-salon',
                order: 10,
                title: __('Accounts per salon'),
                description: __('People who sign in to each salon.'),
                items: array_map(fn (array $row) => [
                    'label' => $row['name'],
                    'value' => $row['members'],
                    'hint' => __(':count branches', ['count' => $row['branches']]),
                ], $overview),
                empty: __('No salons yet.'),
                href: route('admin.salons.index'),
            );

            if ($user->can('salons.create')) {
                $widgets[] = Widget::action('salons.new-salon', 10, __('New salon'), route('admin.salons.create'), 'store');
            }
        }

        return $widgets;
    }
}
