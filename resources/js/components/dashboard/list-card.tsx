import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { ListWidget } from '@/types';
import Panel from './panel';

const tones = {
    success: 'bg-brand-soft text-brand-strong dark:text-brand',
    neutral: 'border border-border text-muted-foreground',
    destructive: 'bg-destructive/10 text-destructive-foreground',
} as const;

function relative(iso: string, now: string, locale: string): string {
    const seconds = (new Date(iso).getTime() - new Date(now).getTime()) / 1000;
    const format = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });
    const steps: [Intl.RelativeTimeFormatUnit, number][] = [
        ['day', 86_400],
        ['hour', 3_600],
        ['minute', 60],
    ];

    for (const [unit, size] of steps) {
        if (Math.abs(seconds) >= size) {
            return format.format(Math.round(seconds / size), unit);
        }
    }

    return format.format(0, 'minute');
}

/** A short list: who or what, a line under it, a tag, when. */
export default function ListCard({
    widget,
    now,
    timezone,
}: {
    widget: ListWidget;
    now: string;
    timezone: string;
}) {
    const { intlLocale } = useTranslation();

    return (
        <Panel title={widget.title} href={widget.href}>
            {widget.items.length === 0 ? (
                <p className="rounded-lg bg-muted/60 px-4 py-6 text-center text-sm text-muted-foreground">
                    {widget.empty}
                </p>
            ) : (
                <ul className="-my-2 divide-y">
                    {widget.items.map((item) => (
                        <li
                            key={item.id}
                            className="flex items-start justify-between gap-3 py-3"
                        >
                            <div className="min-w-0">
                                <p className="truncate text-sm font-medium">
                                    {item.title}
                                </p>
                                {item.subtitle && (
                                    <p className="truncate text-sm text-muted-foreground">
                                        {item.subtitle}
                                    </p>
                                )}
                            </div>
                            <div className="flex shrink-0 flex-col items-end gap-1">
                                {item.badge && (
                                    <span
                                        className={cn(
                                            'rounded-full px-2 py-0.5 text-xs font-medium',
                                            tones[item.badge.tone],
                                        )}
                                    >
                                        {item.badge.label}
                                    </span>
                                )}
                                {item.at && (
                                    <time
                                        dateTime={item.at}
                                        title={new Date(item.at).toLocaleString(
                                            intlLocale,
                                            { timeZone: timezone },
                                        )}
                                        className="text-xs text-muted-foreground"
                                    >
                                        {relative(item.at, now, intlLocale)}
                                    </time>
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}
