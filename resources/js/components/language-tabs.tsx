import { router, usePage } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import type { HTMLAttributes } from 'react';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Sets the locale cookie that the HandleLocale middleware reads, then reloads
 * the page so the server sends text in the new language.
 */
export default function LanguageTabs({
    className = '',
    ...props
}: HTMLAttributes<HTMLDivElement>) {
    const { locales } = usePage().props;
    const { locale } = useTranslation();

    const choose = (value: string) => {
        const maxAge = 365 * 24 * 60 * 60;
        document.cookie = `locale=${value};path=/;max-age=${maxAge};SameSite=Lax`;
        router.reload();
    };

    return (
        <div
            className={cn(
                'inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800',
                className,
            )}
            {...props}
        >
            {Object.entries(locales).map(([value, label]) => (
                <button
                    key={value}
                    type="button"
                    lang={value}
                    aria-pressed={locale === value}
                    onClick={() => choose(value)}
                    className={cn(
                        'flex items-center rounded-md px-3.5 py-1.5 transition-colors',
                        locale === value
                            ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
                            : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60',
                    )}
                >
                    <Languages className="-ml-1 h-4 w-4" />
                    <span className="ml-1.5 text-sm">{label}</span>
                </button>
            ))}
        </div>
    );
}
