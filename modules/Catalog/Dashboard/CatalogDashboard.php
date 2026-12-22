<?php

namespace Modules\Catalog\Dashboard;

use App\Support\Dashboard\DashboardContext;
use App\Support\Dashboard\DashboardWidgets;
use App\Support\Dashboard\Widget;
use Modules\Catalog\Repositories\Contracts\ServiceRepository;
use Modules\Salons\Contracts\CurrentSalon;

/**
 * What the salon sells: how many services, in which categories, at what price.
 */
class CatalogDashboard implements DashboardWidgets
{
    /**
     * Upper bounds (VND, exclusive) of the price bands; the last band is open.
     *
     * @var list<int>
     */
    public const PRICE_BANDS = [200_000, 500_000, 1_000_000];

    public function __construct(
        private readonly CurrentSalon $salon,
        private readonly ServiceRepository $services,
    ) {}

    public function widgets(DashboardContext $context): array
    {
        $salonId = $this->salon->id();

        if ($salonId === null || ! $context->user->can('services.view')) {
            return [];
        }

        $counts = $this->services->dashboardCounts($salonId, $context->from());
        $index = route('admin.services.index');

        $widgets = [
            Widget::stat(
                key: 'catalog.services',
                order: 10,
                label: __('Services on sale'),
                value: $counts['active'],
                hint: $counts['hidden'] > 0 ? (string) __(':count hidden', ['count' => $counts['hidden']]) : null,
                delta: $counts['added'],
                href: $index,
            ),
            Widget::breakdown(
                key: 'catalog.by-category',
                order: 20,
                title: __('Services by category'),
                description: __('Services on sale in each category.'),
                items: array_map(fn (array $row) => [
                    'label' => $row['category'] ?? __('No category'),
                    'value' => $row['count'],
                ], $this->services->activeCountByCategory($salonId)),
                empty: __('No services on sale yet.'),
                href: $index,
            ),
            Widget::breakdown(
                key: 'catalog.by-price',
                order: 30,
                title: __('Services by price'),
                description: __('How many services on sale sit in each price band.'),
                items: $this->priceBands($this->services->activePrices($salonId)),
                empty: __('No services on sale yet.'),
                href: $index,
            ),
        ];

        if ($context->user->can('services.create')) {
            $widgets[] = Widget::task('catalog.first-service', 20, __('Add the services you sell'), $counts['active'] + $counts['hidden'] > 0, route('admin.services.create'));
            $widgets[] = Widget::action('catalog.new-service', 10, __('New service'), route('admin.services.create'), 'scissors');
        }

        return $widgets;
    }

    /**
     * Every band, empty ones included, cheapest first.
     *
     * @param  list<int>  $prices
     * @return list<array{label: string, value: int}>
     */
    private function priceBands(array $prices): array
    {
        if ($prices === []) {
            return [];
        }

        $bands = [];
        $lower = 0;

        foreach ([...self::PRICE_BANDS, null] as $upper) {
            $bands[] = [
                'label' => match (true) {
                    $lower === 0 => __('Under :amount', ['amount' => $this->money((int) $upper)]),
                    $upper === null => __(':amount and up', ['amount' => $this->money($lower)]),
                    default => __(':from to :to', ['from' => $this->money($lower), 'to' => $this->money($upper)]),
                },
                'value' => count(array_filter($prices, fn (int $p) => $p >= $lower && ($upper === null || $p < $upper))),
            ];
            $lower = (int) $upper;
        }

        return $bands;
    }

    private function money(int $amount): string
    {
        return number_format($amount, 0, ',', '.').'đ';
    }
}
