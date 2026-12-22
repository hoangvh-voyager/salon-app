<?php

namespace Modules\Catalog\Repositories\Contracts;

use App\Core\Repositories\Contracts\Repository;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Catalog\Models\Service;

/**
 * @extends Repository<Service>
 */
interface ServiceRepository extends Repository
{
    /**
     * @param  array{search: string, category: string, status: string}  $filters
     * @return LengthAwarePaginator<int, Service>
     */
    public function paginateForSalon(int $salonId, array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Categories the salon already uses, for the filter and for suggestions.
     *
     * @return list<string>
     */
    public function categoriesForSalon(int $salonId): array;

    /**
     * Services on sale and hidden, and how many were added since the given time.
     *
     * @return array{active: int, hidden: int, added: int}
     */
    public function dashboardCounts(int $salonId, CarbonInterface $since): array;

    /**
     * Services on sale per category, most first. A null category is "no category".
     *
     * @return list<array{category: string|null, count: int}>
     */
    public function activeCountByCategory(int $salonId): array;

    /**
     * Prices (VND) of the services on sale.
     *
     * @return list<int>
     */
    public function activePrices(int $salonId): array;
}
