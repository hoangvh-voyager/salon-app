import { Head, Link, router, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { MapPin, Plus, Scissors, Store, UserPlus } from 'lucide-react';
import { useState } from 'react';
import ActivityChart from '@/components/dashboard/activity-chart';
import BreakdownCard from '@/components/dashboard/breakdown-card';
import ListCard from '@/components/dashboard/list-card';
import { AlertsCard, SetupCard } from '@/components/dashboard/setup-card';
import { PlaceholderTile, StatTile } from '@/components/dashboard/stat-tile';
import { Button } from '@/components/ui/button';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type {
    ActionWidget,
    AlertWidget,
    BreakdownWidget,
    DashboardFilters,
    DashboardScope,
    DashboardWidget,
    ListWidget,
    PlaceholderWidget,
    StatWidget,
    TaskWidget,
    TimeseriesWidget,
} from '@/types';

type Props = {
    scope: DashboardScope;
    filters: DashboardFilters;
    ranges: number[];
    widgets: DashboardWidget[];
    now: string;
    timezone: string;
};

const actionIcons: Record<string, LucideIcon> = {
    'map-pin': MapPin,
    scissors: Scissors,
    store: Store,
    'user-plus': UserPlus,
};

const selectClass =
    'h-9 rounded-md border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function ofType<T extends DashboardWidget['type']>(
    widgets: DashboardWidget[],
    type: T,
) {
    return widgets.filter(
        (w): w is Extract<DashboardWidget, { type: T }> => w.type === type,
    );
}

export default function Dashboard({
    scope,
    filters,
    ranges,
    widgets,
    now,
    timezone,
}: Props) {
    const { auth } = usePage().props;
    const { t, intlLocale } = useTranslation();
    const [loading, setLoading] = useState(false);

    const stats = ofType(widgets, 'stat') as StatWidget[];
    const placeholders = ofType(widgets, 'placeholder') as PlaceholderWidget[];
    const series = ofType(widgets, 'timeseries') as TimeseriesWidget[];
    const breakdowns = ofType(widgets, 'breakdown') as BreakdownWidget[];
    const tasks = ofType(widgets, 'task') as TaskWidget[];
    const alerts = ofType(widgets, 'alert') as AlertWidget[];
    const lists = ofType(widgets, 'list') as ListWidget[];
    const actions = ofType(widgets, 'action') as ActionWidget[];

    const setupLeft = tasks.some((task) => !task.done);
    const branchMatters = widgets.some(
        (w) => 'scope' in w && w.scope === 'branch',
    );
    const branches = scope?.branches ?? [];
    const showBranch = branchMatters && branches.length > 1;
    // Tag the cards that ignore the branch filter, only while one is set.
    const wholeSalon = (w: { scope: 'branch' | 'salon' }) =>
        filters.branch !== null && w.scope === 'salon';

    const apply = (next: Partial<DashboardFilters>) => {
        const query = { ...filters, ...next };

        router.get(
            dashboard().url,
            {
                range: query.range === 30 ? undefined : query.range,
                branch: query.branch ?? undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['widgets', 'filters'],
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    };

    const hour = Number(
        new Intl.DateTimeFormat('en-GB', {
            hour: 'numeric',
            hourCycle: 'h23',
            timeZone: timezone,
        }).format(new Date(now)),
    );
    const greeting =
        hour < 11
            ? t('Good morning, :name', { name: auth.user.name })
            : hour < 18
              ? t('Good afternoon, :name', { name: auth.user.name })
              : t('Good evening, :name', { name: auth.user.name });
    const today = new Date(now).toLocaleDateString(intlLocale, {
        timeZone: timezone,
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    const side = [
        ...(setupLeft ? [<SetupCard key="setup" tasks={tasks} />] : []),
        ...(alerts.length ? [<AlertsCard key="alerts" alerts={alerts} />] : []),
        ...lists.map((list) => (
            <ListCard
                key={list.key}
                widget={list}
                now={now}
                timezone={timezone}
            />
        )),
    ];

    const cards = breakdowns.map((b) => (
        <BreakdownCard key={b.key} widget={b} wholeSalon={wholeSalon(b)} />
    ));

    return (
        <>
            <Head title={t('Dashboard')} />

            <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 md:gap-8 md:p-8">
                <header className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div className="space-y-1">
                        <p className="text-sm text-muted-foreground first-letter:uppercase">
                            {today}
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight text-balance md:text-3xl">
                            {greeting}
                        </h1>
                        {scope && (
                            <p className="text-[15px] text-muted-foreground">
                                {t(':salon · :count branches', {
                                    salon: scope.label,
                                    count: branches.length,
                                })}
                            </p>
                        )}
                    </div>
                    {actions.length > 0 && (
                        <div className="flex flex-wrap gap-2">
                            {actions.map((action, i) => {
                                const Icon = actionIcons[action.icon] ?? Plus;

                                return (
                                    <Button
                                        key={action.key}
                                        asChild
                                        variant={
                                            i === 0 ? 'default' : 'outline'
                                        }
                                        className="h-10"
                                    >
                                        <Link href={action.href}>
                                            <Icon aria-hidden="true" />
                                            {action.label}
                                        </Link>
                                    </Button>
                                );
                            })}
                        </div>
                    )}
                </header>

                {widgets.length === 0 ? (
                    <p className="rounded-xl border bg-card p-6 text-[15px] text-muted-foreground">
                        {t(
                            'You are signed in. Ask an admin if you need access to more pages.',
                        )}
                    </p>
                ) : (
                    <>
                        <div className="flex flex-wrap items-center gap-3">
                            <ToggleGroup
                                type="single"
                                variant="outline"
                                value={String(filters.range)}
                                onValueChange={(value) =>
                                    value && apply({ range: Number(value) })
                                }
                                aria-label={t('Period')}
                            >
                                {ranges.map((range) => (
                                    <ToggleGroupItem
                                        key={range}
                                        value={String(range)}
                                        className="h-9 px-3 data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                                    >
                                        {t(':days days', { days: range })}
                                    </ToggleGroupItem>
                                ))}
                            </ToggleGroup>
                            {showBranch && (
                                <>
                                    <label
                                        htmlFor="branch-filter"
                                        className="sr-only"
                                    >
                                        {t('Branch')}
                                    </label>
                                    <select
                                        id="branch-filter"
                                        value={filters.branch ?? ''}
                                        onChange={(e) =>
                                            apply({
                                                branch: e.target.value
                                                    ? Number(e.target.value)
                                                    : null,
                                            })
                                        }
                                        className={selectClass}
                                    >
                                        <option value="">
                                            {t('All branches')}
                                        </option>
                                        {branches.map((b) => (
                                            <option key={b.id} value={b.id}>
                                                {b.name}
                                            </option>
                                        ))}
                                    </select>
                                </>
                            )}
                            <p
                                className="text-sm text-muted-foreground"
                                aria-live="polite"
                            >
                                {loading ? t('Updating…') : ''}
                            </p>
                        </div>

                        <div
                            className={cn(
                                'flex flex-col gap-6 transition-opacity',
                                loading && 'opacity-60',
                            )}
                        >
                            {stats.length > 0 && (
                                <dl className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                                    {stats.map((stat) => (
                                        <StatTile
                                            key={stat.key}
                                            stat={stat}
                                            days={filters.range}
                                            wholeSalon={wholeSalon(stat)}
                                        />
                                    ))}
                                </dl>
                            )}

                            {placeholders.length > 0 && (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {placeholders.map((p) => (
                                        <PlaceholderTile
                                            key={p.key}
                                            widget={p}
                                        />
                                    ))}
                                </div>
                            )}

                            {series.length > 0 ? (
                                <>
                                    <div className="grid items-start gap-6 lg:grid-cols-3">
                                        <div className="flex flex-col gap-6 lg:col-span-2">
                                            {series.map((s) => (
                                                <ActivityChart
                                                    key={s.key}
                                                    widget={s}
                                                    days={filters.range}
                                                    wholeSalon={wholeSalon(s)}
                                                />
                                            ))}
                                        </div>
                                        {side.length > 0 && (
                                            <div className="flex flex-col gap-6">
                                                {side}
                                            </div>
                                        )}
                                    </div>
                                    {cards.length > 0 && (
                                        <div
                                            className={cn(
                                                'grid items-start gap-6 md:grid-cols-2',
                                                cards.length % 3 === 0 &&
                                                    'xl:grid-cols-3',
                                            )}
                                        >
                                            {cards}
                                        </div>
                                    )}
                                </>
                            ) : (
                                // No chart: lists and breakdowns share one grid.
                                [...side, ...cards].length > 0 && (
                                    <div className="grid items-start gap-6 lg:grid-cols-2">
                                        {side}
                                        {cards}
                                    </div>
                                )
                            )}
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
