<?php

namespace App\Support\Dashboard;

/**
 * A module's part of the dashboard. List the class in the module provider's
 * $dashboard; it is asked only while the module is on.
 *
 * Return nothing the user may not see: check permissions and the salon here,
 * the dashboard does not filter for you.
 */
interface DashboardWidgets
{
    /**
     * @return list<array<string, mixed>> Built with the Widget helpers.
     */
    public function widgets(DashboardContext $context): array;
}
