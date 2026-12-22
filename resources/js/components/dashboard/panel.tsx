import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * The frame every dashboard card shares: title, one line saying what it shows,
 * an optional "see all" link and, when a branch is picked but the card covers
 * the whole salon, a tag saying so.
 */
export default function Panel({
    title,
    description,
    href,
    linkLabel,
    wholeSalon = false,
    className,
    children,
}: {
    title: string;
    description?: string;
    href?: string | null;
    linkLabel?: string;
    wholeSalon?: boolean;
    className?: string;
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <section
            className={cn(
                'flex flex-col gap-5 rounded-xl border bg-card p-5 md:p-6',
                className,
            )}
        >
            <header className="flex items-start justify-between gap-4">
                <div className="min-w-0 space-y-1">
                    <h2 className="flex flex-wrap items-center gap-2 text-[15px] font-semibold">
                        {title}
                        {wholeSalon && (
                            <span className="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                                {t('Whole salon')}
                            </span>
                        )}
                    </h2>
                    {description && (
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {href && (
                    <Link
                        href={href}
                        className="group inline-flex min-h-9 shrink-0 items-center gap-1 rounded-md px-2 text-sm font-medium text-primary transition-colors hover:bg-brand-soft"
                    >
                        {linkLabel ?? t('See all')}
                        <ArrowRight
                            className="size-3.5 transition-transform group-hover:translate-x-0.5"
                            aria-hidden="true"
                        />
                    </Link>
                )}
            </header>
            {children}
        </section>
    );
}
