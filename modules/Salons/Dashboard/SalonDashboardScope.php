<?php

namespace Modules\Salons\Dashboard;

use App\Support\Dashboard\DashboardScope;
use Modules\Salons\Contracts\CurrentSalon;

/**
 * The dashboard is about the salon the user works in.
 */
class SalonDashboardScope implements DashboardScope
{
    public function __construct(private readonly CurrentSalon $salon) {}

    public function label(): ?string
    {
        return $this->salon->summary()['name'] ?? null;
    }

    public function branches(): array
    {
        return $this->salon->branchOptions();
    }
}
