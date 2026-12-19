import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const label = (role: string) =>
    role
        .split('-')
        .map((part, i) =>
            i === 0 ? part[0].toUpperCase() + part.slice(1) : part,
        )
        .join(' ');

export default function RoleBadge({ role }: { role: string }) {
    const { t } = useTranslation();

    return (
        <span
            className={cn(
                'inline-flex h-6 items-center rounded-full border px-2.5 text-xs font-medium whitespace-nowrap',
                role === 'super-admin'
                    ? 'border-transparent bg-foreground text-background'
                    : role === 'admin'
                      ? 'border-transparent bg-brand-soft text-brand-strong dark:text-brand'
                      : 'border-border bg-card text-muted-foreground',
            )}
        >
            {t(label(role))}
        </span>
    );
}

export { label as roleLabel };
