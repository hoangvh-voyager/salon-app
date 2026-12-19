import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

export default function Pagination<T>({
    page,
    noun,
}: {
    page: Paginated<T>;
    noun?: string;
}) {
    const { t } = useTranslation();

    if (page.total === 0) {
        return null;
    }

    // Laravel sends "« Previous" and "Next »" as the first and last links.
    const numbered = page.links.slice(1, -1);

    return (
        <nav
            aria-label={t('Pagination')}
            className="flex flex-col items-center justify-between gap-3 border-t px-4 py-3 sm:flex-row"
        >
            <p className="tabular text-sm text-muted-foreground">
                {t(':from–:to of :total :noun', {
                    from: page.from ?? 0,
                    to: page.to ?? 0,
                    total: page.total,
                    noun: noun ?? t('results'),
                })}
            </p>

            {page.last_page > 1 && (
                <div className="flex items-center gap-1">
                    <PageLink
                        href={page.prev_page_url}
                        label={t('Previous page')}
                    >
                        <ChevronLeft className="size-4" />
                    </PageLink>
                    {numbered.map((link, i) =>
                        link.url ? (
                            <PageLink
                                key={i}
                                href={link.url}
                                active={link.active}
                                label={t('Page :number', {
                                    number: link.label,
                                })}
                            >
                                {link.label}
                            </PageLink>
                        ) : (
                            <span
                                key={i}
                                className="px-1.5 text-sm text-muted-foreground"
                            >
                                …
                            </span>
                        ),
                    )}
                    <PageLink href={page.next_page_url} label={t('Next page')}>
                        <ChevronRight className="size-4" />
                    </PageLink>
                </div>
            )}
        </nav>
    );
}

function PageLink({
    href,
    active = false,
    label,
    children,
}: {
    href: string | null;
    active?: boolean;
    label: string;
    children: React.ReactNode;
}) {
    const className = cn(
        'tabular inline-flex size-9 items-center justify-center rounded-md text-sm transition-colors duration-150',
        active
            ? 'bg-foreground font-medium text-background'
            : 'text-foreground hover:bg-accent',
        !href && 'pointer-events-none opacity-40',
    );

    if (!href) {
        return (
            <span className={className} aria-disabled="true" aria-label={label}>
                {children}
            </span>
        );
    }

    return (
        <Link
            href={href}
            preserveScroll
            preserveState
            className={className}
            aria-label={label}
            aria-current={active ? 'page' : undefined}
        >
            {children}
        </Link>
    );
}
