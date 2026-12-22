<?php

namespace Modules\Staff\Dashboard;

use App\Support\Dashboard\DashboardContext;
use App\Support\Dashboard\DashboardWidgets;
use App\Support\Dashboard\Widget;
use Modules\Catalog\Contracts\ServiceDirectory;
use Modules\Salons\Contracts\CurrentSalon;
use Modules\Staff\Models\StaffMember;
use Modules\Staff\Repositories\Contracts\StaffMemberRepository;

/**
 * Who works where, in which job, and the gaps: people with no branch,
 * services nobody can do.
 */
class StaffDashboard implements DashboardWidgets
{
    public function __construct(
        private readonly CurrentSalon $salon,
        private readonly StaffMemberRepository $staff,
        private readonly ServiceDirectory $services,
    ) {}

    public function widgets(DashboardContext $context): array
    {
        $salonId = $this->salon->id();

        if ($salonId === null || ! $context->user->can('staff.view')) {
            return [];
        }

        $counts = $this->staff->dashboardCounts($salonId, $context->branchId, $context->from());
        $index = route('admin.staff.index');

        $widgets = [
            Widget::stat(
                key: 'staff.active',
                order: 20,
                label: __('Staff working'),
                value: $counts['active'],
                hint: $counts['inactive'] > 0 ? (string) __(':count not working', ['count' => $counts['inactive']]) : null,
                delta: $counts['added'],
                href: $index,
                scope: 'branch',
            ),
            Widget::breakdown(
                key: 'staff.by-position',
                order: 50,
                title: __('Staff by job'),
                description: __('People working, by what they do.'),
                items: $this->byPosition($salonId, $context->branchId),
                empty: __('Nobody is working here yet.'),
                href: $index,
                scope: 'branch',
            ),
        ];

        // Setup steps, alerts and the branch breakdown are about the whole
        // salon, so they ignore the branch filter.
        $salonWide = $context->branchId === null ? $counts : $this->staff->dashboardCounts($salonId, null, $context->from());
        $byBranch = $this->staff->activeCountByBranch($salonId);
        $unassigned = $byBranch['none'] ?? 0;
        $branches = $this->salon->branchOptions();
        $activeIds = array_column($this->salon->branchOptions(activeOnly: true), 'id');

        // Paused branches only show while someone still works there.
        $shown = array_values(array_filter(
            $branches,
            fn (array $branch) => in_array($branch['id'], $activeIds, true) || ($byBranch[$branch['id']] ?? 0) > 0,
        ));

        if ($context->user->can('staff.create')) {
            $widgets[] = Widget::task('staff.first', 30, __('Add your staff'), $salonWide['active'] + $salonWide['inactive'] > 0, route('admin.staff.create'));
        }

        if (count($shown) > 1 || $unassigned > 0) {
            $widgets[] = Widget::breakdown(
                key: 'staff.by-branch',
                order: 40,
                title: __('Staff by branch'),
                description: __('People working at each branch.'),
                items: $this->byBranch($shown, $byBranch),
                empty: __('Nobody is working here yet.'),
                href: $index,
            );
        }

        if ($unassigned > 0) {
            $widgets[] = Widget::alert('staff.unassigned', 10, __(':count working staff have no branch', ['count' => $unassigned]), $index);
        }

        $empty = array_filter($branches, fn (array $branch) => in_array($branch['id'], $activeIds, true) && ($byBranch[$branch['id']] ?? 0) === 0);

        if ($empty !== []) {
            $widgets[] = Widget::alert(
                'staff.empty-branches',
                15,
                count($empty) === 1
                    ? (string) __('Nobody is working at :branch yet', ['branch' => reset($empty)['name']])
                    : (string) __(':count branches have nobody working', ['count' => count($empty)]),
                $index,
            );
        }

        $uncovered = $this->uncoveredServices($salonId);

        if ($uncovered > 0 && $context->user->can('services.view')) {
            $widgets[] = Widget::alert('staff.uncovered-services', 20, __(':count services on sale have nobody who can do them', ['count' => $uncovered]), $index);
        }

        if ($context->user->can('staff.create')) {
            $widgets[] = Widget::action('staff.new', 20, __('New staff member'), route('admin.staff.create'), 'user-plus');
        }

        return $widgets;
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function byPosition(int $salonId, ?int $branchId): array
    {
        $counts = $this->staff->activeCountByPosition($salonId, $branchId);

        if ($counts === []) {
            return [];
        }

        $labels = [
            StaffMember::TECHNICIAN => __('Technician'),
            StaffMember::RECEPTIONIST => __('Receptionist'),
            StaffMember::MANAGER => __('Manager'),
        ];

        return array_map(fn (string $position) => [
            'label' => $labels[$position],
            'value' => $counts[$position] ?? 0,
        ], array_keys($labels));
    }

    /**
     * @param  list<array{id: int, name: string}>  $branches
     * @param  array<int|string, int>  $counts  from activeCountByBranch()
     * @return list<array{label: string, value: int}>
     */
    private function byBranch(array $branches, array $counts): array
    {
        $rows = array_map(fn (array $branch) => [
            'label' => $branch['name'],
            'value' => $counts[$branch['id']] ?? 0,
        ], $branches);

        usort($rows, fn (array $a, array $b) => $b['value'] <=> $a['value']);

        if (($counts['none'] ?? 0) > 0) {
            $rows[] = ['label' => __('No branch'), 'value' => $counts['none']];
        }

        return $rows;
    }

    private function uncoveredServices(int $salonId): int
    {
        $onSale = array_column($this->services->optionsForSalon($salonId), 'id');

        return count(array_diff($onSale, $this->staff->coveredServiceIds($salonId)));
    }
}
