<?php

namespace App\Support\Dashboard;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * What the dashboard is showing: who is looking, over how many days and,
 * when the salon has more than one branch, which branch.
 */
final readonly class DashboardContext
{
    /**
     * The periods a person can pick, in days.
     *
     * @var list<int>
     */
    public const RANGES = [7, 30, 90];

    public const DEFAULT_RANGE = 30;

    public function __construct(
        public User $user,
        public int $days,
        public ?int $branchId,
        public string $timezone,
    ) {}

    /**
     * Start of the period: midnight, in the display timezone, of the first
     * of the last $days days (today included), as a UTC time for queries.
     */
    public function from(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone)
            ->startOfDay()
            ->subDays($this->days - 1)
            ->utc();
    }

    /**
     * Every day of the period as Y-m-d in the display timezone, oldest first.
     *
     * @return list<string>
     */
    public function days(): array
    {
        $first = CarbonImmutable::now($this->timezone)->startOfDay()->subDays($this->days - 1);

        return array_map(
            fn (int $offset) => $first->addDays($offset)->toDateString(),
            range(0, $this->days - 1),
        );
    }
}
