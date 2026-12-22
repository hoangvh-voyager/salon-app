import { Link } from '@inertiajs/react';
import { Clock3 } from 'lucide-react';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PlaceholderWidget, StatWidget } from '@/types';

const money = new Intl.NumberFormat('vi-VN', {
    style: 'currency',
    currency: 'VND',
    maximumFractionDigits: 0,
});

/**
 * A headline figure: label, value, what changed in the period, one hint.
 * The whole tile is a link when the figure has a page behind it.
 */
export function StatTile({
    stat,
    days,
    wholeSalon,
}: {
    stat: StatWidget;
    days: number;
    wholeSalon: boolean;
}) {
    const { t, intlLocale } = useTranslation();
    const value =
        stat.format === 'money'
            ? money.format(stat.value)
            : stat.value.toLocaleString(intlLocale);

    const body = (
        <>
            <dt className="flex items-center justify-between gap-2 text-sm text-muted-foreground">
                {stat.href ? (
                    <Link
                        href={stat.href}
                        className="outline-none after:absolute after:inset-0 after:rounded-xl after:content-['']"
                    >
                        {stat.label}
                    </Link>
                ) : (
                    stat.label
                )}
                {wholeSalon && (
                    <span className="rounded-full bg-muted px-2 py-0.5 text-xs">
                        {t('Whole salon')}
                    </span>
                )}
            </dt>
            <dd className="text-2xl font-semibold tracking-tight sm:text-3xl">
                {value}
            </dd>
            <dd className="mt-auto space-y-0.5 text-sm">
                {stat.delta !== null && (
                    <p
                        className={
                            stat.delta > 0
                                ? 'font-medium text-success'
                                : 'text-muted-foreground'
                        }
                    >
                        {stat.delta > 0
                            ? t('+:count in the last :days days', {
                                  count: stat.delta.toLocaleString(intlLocale),
                                  days,
                              })
                            : t('None added in the last :days days', { days })}
                    </p>
                )}
                {stat.hint && (
                    <p className="text-muted-foreground">{stat.hint}</p>
                )}
            </dd>
        </>
    );

    const frame =
        'flex h-full min-h-32 flex-col gap-2 rounded-xl border bg-card p-4 sm:p-5';

    // A <dl> holds dt/dd pairs in <div>s; the link goes inside the group.
    return (
        <div className="relative">
            <div
                className={cn(
                    frame,
                    stat.href &&
                        'transition-[border-color,box-shadow] has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-ring has-[a:hover]:border-primary/50 has-[a:hover]:shadow-sm',
                )}
            >
                {body}
            </div>
        </div>
    );
}

/** A figure that a later module will fill in: dashed, quiet, says when. */
export function PlaceholderTile({ widget }: { widget: PlaceholderWidget }) {
    const { t } = useTranslation();

    return (
        <div className="flex items-center gap-4 rounded-xl border border-dashed px-5 py-4">
            <span
                className="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground"
                aria-hidden="true"
            >
                <Clock3 className="size-4" />
            </span>
            <div className="min-w-0 grow">
                <p className="text-sm font-medium">{widget.label}</p>
                <p className="text-sm text-muted-foreground">
                    {widget.description}
                </p>
            </div>
            <span className="shrink-0 rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground">
                {t('Coming soon')}
            </span>
        </div>
    );
}
