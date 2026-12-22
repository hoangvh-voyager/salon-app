import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import type { ChartConfig } from '@/components/ui/chart';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import { useTranslation } from '@/lib/i18n';
import type { TimeseriesWidget } from '@/types';
import Panel from './panel';

/**
 * Counts per day as columns in the accent colour, one series, so no legend.
 * The period total leads; the table view below is for screen readers.
 */
export default function ActivityChart({
    widget,
    days,
    wholeSalon,
}: {
    widget: TimeseriesWidget;
    days: number;
    wholeSalon: boolean;
}) {
    const { t, intlLocale } = useTranslation();
    const total = widget.points.reduce((sum, p) => sum + p.value, 0);
    const busiest = widget.points.reduce(
        (best, p) => (p.value > best.value ? p : best),
        widget.points[0] ?? { date: '', value: 0 },
    );

    // Parse Y-m-d as a calendar day, not as UTC midnight.
    const day = (iso: string) => {
        const [y, m, d] = iso.split('-').map(Number);

        return new Date(y, m - 1, d);
    };
    const short = (iso: string) =>
        day(iso).toLocaleDateString(intlLocale, {
            day: 'numeric',
            month: 'numeric',
        });
    const long = (iso: string) =>
        day(iso).toLocaleDateString(intlLocale, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
        });

    const config = {
        value: { label: t('Changes'), color: 'var(--chart-1)' },
    } satisfies ChartConfig;

    return (
        <Panel
            title={widget.title}
            description={widget.description}
            href={widget.href}
            linkLabel={t('Open the log')}
            wholeSalon={wholeSalon}
        >
            <div className="flex flex-wrap items-end gap-x-8 gap-y-2">
                <p>
                    <span className="text-4xl font-semibold tracking-tight">
                        {total.toLocaleString(intlLocale)}
                    </span>{' '}
                    <span className="text-sm text-muted-foreground">
                        {t('changes in the last :days days', { days })}
                    </span>
                </p>
                {busiest.value > 0 && (
                    <p className="text-sm text-muted-foreground">
                        {t('Busiest day: :day (:count)', {
                            day: long(busiest.date),
                            count: busiest.value,
                        })}
                    </p>
                )}
            </div>

            <ChartContainer
                config={config}
                className="aspect-auto h-56 w-full"
                aria-hidden="true"
            >
                <BarChart
                    data={widget.points}
                    margin={{ top: 4, right: 0, left: 0, bottom: 0 }}
                    barCategoryGap={days > 30 ? 1 : 2}
                >
                    <CartesianGrid vertical={false} strokeWidth={1} />
                    <XAxis
                        dataKey="date"
                        tickLine={false}
                        axisLine={false}
                        tickMargin={8}
                        minTickGap={24}
                        tickFormatter={short}
                    />
                    <YAxis
                        width={28}
                        tickLine={false}
                        axisLine={false}
                        allowDecimals={false}
                        tickMargin={4}
                    />
                    <ChartTooltip
                        cursor={{ fillOpacity: 0.5 }}
                        content={
                            <ChartTooltipContent
                                labelFormatter={(_, payload) =>
                                    long(
                                        String(
                                            payload?.[0]?.payload?.date ?? '',
                                        ),
                                    )
                                }
                            />
                        }
                    />
                    <Bar
                        dataKey="value"
                        fill="var(--color-value)"
                        radius={[4, 4, 0, 0]}
                        maxBarSize={24}
                    />
                </BarChart>
            </ChartContainer>

            <table className="sr-only">
                <caption>{widget.title}</caption>
                <thead>
                    <tr>
                        <th scope="col">{t('Day')}</th>
                        <th scope="col">{t('Changes')}</th>
                    </tr>
                </thead>
                <tbody>
                    {widget.points.map((p) => (
                        <tr key={p.date}>
                            <td>{long(p.date)}</td>
                            <td>{p.value}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Panel>
    );
}
