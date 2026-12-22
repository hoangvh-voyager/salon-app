<?php

namespace App\Support\Dashboard;

/**
 * Who the dashboard is about, when that is narrower than the whole platform:
 * the salon's name and its branches, for the branch filter. A module binds
 * it (the Salons module does); without one the dashboard has no filter.
 */
interface DashboardScope
{
    /**
     * Name shown under the greeting, or null when the user works in no salon.
     */
    public function label(): ?string;

    /**
     * Branches to filter by.
     *
     * @return list<array{id: int, name: string}>
     */
    public function branches(): array;
}
