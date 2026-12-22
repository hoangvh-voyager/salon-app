<?php

namespace App\Support\Dashboard;

use App\Modules\ModuleManager;
use Illuminate\Contracts\Container\Container;

/**
 * Collects the widgets of every module that is on. The core knows nothing
 * about salons, services or staff: each module adds its own part.
 */
class Dashboard
{
    /**
     * Each source and the module it belongs to (null: always on).
     *
     * @var array<class-string<DashboardWidgets>, string|null>
     */
    private array $sources = [];

    public function __construct(private readonly Container $container) {}

    /**
     * @param  class-string<DashboardWidgets>  $source
     */
    public function register(string $source, ?string $module = null): void
    {
        $this->sources[$source] = $module;
    }

    public function scope(): ?DashboardScope
    {
        return $this->container->bound(DashboardScope::class)
            ? $this->container->make(DashboardScope::class)
            : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function widgets(DashboardContext $context): array
    {
        $widgets = [];
        $modules = $this->container->make(ModuleManager::class);

        foreach ($this->sources as $source => $module) {
            // Checked here too, not only at boot: a module switched off since
            // then must not keep showing its figures.
            if ($module !== null && ! $modules->isEnabled($module)) {
                continue;
            }

            /** @var DashboardWidgets $widgetSource */
            $widgetSource = $this->container->make($source);
            array_push($widgets, ...$widgetSource->widgets($context));
        }

        usort($widgets, fn (array $a, array $b) => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));

        return $widgets;
    }
}
