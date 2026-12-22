import { useTranslation } from '@/lib/i18n';
import type { BreakdownWidget } from '@/types';
import Panel from './panel';

/**
 * Parts of a whole as a meter list: name and figure on one line, the bar
 * under it, every bar against the largest part, one hue. The server sends
 * the order (largest first, or the natural order for bands).
 */
export default function BreakdownCard({
    widget,
    wholeSalon,
}: {
    widget: BreakdownWidget;
    wholeSalon: boolean;
}) {
    const { intlLocale } = useTranslation();
    const total = widget.items.reduce((sum, item) => sum + item.value, 0);
    const max = Math.max(1, ...widget.items.map((item) => item.value));

    return (
        <Panel
            title={widget.title}
            description={widget.description}
            href={widget.href}
            wholeSalon={wholeSalon}
        >
            {total === 0 ? (
                <p className="rounded-lg bg-muted/60 px-4 py-6 text-center text-sm text-muted-foreground">
                    {widget.empty}
                </p>
            ) : (
                <ul className="flex flex-col gap-4">
                    {/* Labels can repeat (two salons with one name), and
                        the server sends a fixed order: key by position. */}
                    {widget.items.map((item, index) => {
                        const share = Math.round((item.value / total) * 100);

                        return (
                            <li key={index} className="flex flex-col gap-1.5">
                                <div className="flex items-baseline justify-between gap-3 text-sm">
                                    <span className="min-w-0 truncate font-medium">
                                        {item.label}
                                        {item.hint && (
                                            <span className="ml-2 font-normal text-muted-foreground">
                                                {item.hint}
                                            </span>
                                        )}
                                    </span>
                                    <span className="shrink-0 tabular-nums">
                                        {item.value.toLocaleString(intlLocale)}
                                        <span className="ml-1.5 text-muted-foreground">
                                            {share}%
                                        </span>
                                    </span>
                                </div>
                                <div
                                    className="h-2 overflow-hidden rounded-full bg-brand-soft"
                                    aria-hidden="true"
                                >
                                    <div
                                        className="h-full rounded-full bg-primary transition-[width] duration-500 ease-out"
                                        style={{
                                            width: `${(item.value / max) * 100}%`,
                                        }}
                                    />
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
        </Panel>
    );
}
