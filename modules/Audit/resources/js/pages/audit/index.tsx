import { Head, router } from '@inertiajs/react';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/lib/i18n';
import audit from '@/routes/admin/audit';
import type { Paginated } from '@/types';

type Change = { field: string; old: unknown; new: unknown };

type LogRow = {
    id: number;
    user: string | null;
    event: 'created' | 'updated' | 'deleted';
    subject_type: string;
    subject_name: string;
    changes: Change[];
    created_at: string;
};

type Filters = { user: string; from: string; to: string };

type Props = {
    salon: { id: number; name: string } | null;
    logs: Paginated<LogRow> | null;
    filters: Filters;
    actors: { id: number; name: string }[];
    timezone: string;
};

const selectClass =
    'h-10 rounded-md border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const eventLabels: Record<LogRow['event'], string> = {
    created: 'Added',
    updated: 'Changed',
    deleted: 'Deleted',
};

const eventVariants: Record<
    LogRow['event'],
    'secondary' | 'outline' | 'destructive'
> = {
    created: 'secondary',
    updated: 'outline',
    deleted: 'destructive',
};

export default function AuditIndex({
    salon,
    logs,
    filters,
    actors,
    timezone,
}: Props) {
    const { t, intlLocale } = useTranslation();

    const dateTime = new Intl.DateTimeFormat(intlLocale, {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: timezone,
    });

    const apply = (next: Partial<Filters>) => {
        const query = { ...filters, ...next };

        router.get(
            audit.index().url,
            {
                user: query.user || undefined,
                from: query.from || undefined,
                to: query.to || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const filtered =
        filters.user !== '' || filters.from !== '' || filters.to !== '';

    // Column names come from the database, so a column without a label
    // shows as it is.
    const fieldLabel = (field: string): string => {
        const key = `field.${field}`;
        const label = t(key);

        return label === key ? field : label;
    };

    const show = (value: unknown): string => {
        if (value === null || value === undefined || value === '') {
            return t('(empty)');
        }

        if (typeof value === 'boolean') {
            return value ? t('Yes') : t('No');
        }

        if (typeof value === 'string') {
            return value;
        }

        if (typeof value === 'number' || typeof value === 'bigint') {
            return value.toString();
        }

        return JSON.stringify(value);
    };

    return (
        <>
            <Head title={t('Activity log')} />

            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title={t('Activity log')}
                    description={
                        salon
                            ? t(
                                  'Who added, changed or deleted what in :salon, newest first.',
                                  { salon: salon.name },
                              )
                            : t(
                                  'Who added, changed or deleted what in a salon, newest first.',
                              )
                    }
                />

                {logs === null ? (
                    <div className="flex flex-col items-center gap-2 rounded-xl border bg-card px-6 py-16 text-center shadow-xs">
                        <p className="font-medium">
                            {t("You don't work in a salon yet")}
                        </p>
                        <p className="max-w-sm text-sm text-muted-foreground">
                            {t(
                                'Ask the platform team to add your account to a salon. Super admins pick a salon to work in from the Salons page.',
                            )}
                        </p>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                        <div className="flex flex-col gap-3 border-b p-4 sm:flex-row sm:items-end">
                            <div className="flex flex-1 flex-col gap-1.5">
                                <label
                                    htmlFor="audit-user"
                                    className="text-[13px] text-muted-foreground"
                                >
                                    {t('Person')}
                                </label>
                                <select
                                    id="audit-user"
                                    value={filters.user}
                                    onChange={(e) =>
                                        apply({ user: e.target.value })
                                    }
                                    className={selectClass}
                                >
                                    <option value="">{t('Everyone')}</option>
                                    {actors.map((actor) => (
                                        <option
                                            key={actor.id}
                                            value={String(actor.id)}
                                        >
                                            {actor.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="flex flex-col gap-1.5">
                                <label
                                    htmlFor="audit-from"
                                    className="text-[13px] text-muted-foreground"
                                >
                                    {t('From')}
                                </label>
                                <Input
                                    id="audit-from"
                                    type="date"
                                    value={filters.from}
                                    onChange={(e) =>
                                        apply({ from: e.target.value })
                                    }
                                />
                            </div>
                            <div className="flex flex-col gap-1.5">
                                <label
                                    htmlFor="audit-to"
                                    className="text-[13px] text-muted-foreground"
                                >
                                    {t('To')}
                                </label>
                                <Input
                                    id="audit-to"
                                    type="date"
                                    value={filters.to}
                                    onChange={(e) =>
                                        apply({ to: e.target.value })
                                    }
                                />
                            </div>
                            {filtered && (
                                <Button
                                    variant="ghost"
                                    onClick={() =>
                                        apply({ user: '', from: '', to: '' })
                                    }
                                >
                                    {t('Clear filters')}
                                </Button>
                            )}
                        </div>

                        <ol className="divide-y">
                            {logs.data.map((log) => (
                                <li key={log.id} className="space-y-2 p-4">
                                    <div className="flex flex-wrap items-center gap-2 text-sm">
                                        <Badge
                                            variant={eventVariants[log.event]}
                                        >
                                            {t(eventLabels[log.event])}
                                        </Badge>
                                        <span className="text-muted-foreground">
                                            {t(log.subject_type)}
                                        </span>
                                        <span className="font-medium">
                                            {log.subject_name}
                                        </span>
                                    </div>
                                    <p className="text-[13px] text-muted-foreground">
                                        {t(':person on :time', {
                                            person: log.user ?? t('Someone'),
                                            time: dateTime.format(
                                                new Date(log.created_at),
                                            ),
                                        })}
                                    </p>
                                    {log.event === 'updated' &&
                                        log.changes.length > 0 && (
                                            <ul className="space-y-1 text-sm">
                                                {log.changes.map((change) => (
                                                    <li
                                                        key={change.field}
                                                        className="break-words"
                                                    >
                                                        <span className="text-muted-foreground">
                                                            {fieldLabel(
                                                                change.field,
                                                            )}
                                                            :{' '}
                                                        </span>
                                                        {change.old === null &&
                                                        change.new === null ? (
                                                            t('changed')
                                                        ) : (
                                                            <>
                                                                <span className="line-through decoration-muted-foreground/60">
                                                                    {show(
                                                                        change.old,
                                                                    )}
                                                                </span>
                                                                {' → '}
                                                                <span>
                                                                    {show(
                                                                        change.new,
                                                                    )}
                                                                </span>
                                                            </>
                                                        )}
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                </li>
                            ))}
                        </ol>

                        {logs.data.length === 0 && (
                            <div className="flex flex-col items-center gap-2 px-6 py-16 text-center">
                                <p className="font-medium">
                                    {filtered
                                        ? t('Nothing matches these filters')
                                        : t('Nothing in the log yet')}
                                </p>
                                <p className="max-w-sm text-sm text-muted-foreground">
                                    {filtered
                                        ? t(
                                              'Try another person or dates, or clear the filters.',
                                          )
                                        : t(
                                              'Changes to branches, services, staff and the team show up here.',
                                          )}
                                </p>
                            </div>
                        )}

                        <Pagination page={logs} noun={t('entries')} />
                    </div>
                )}
            </div>
        </>
    );
}

AuditIndex.layout = {
    breadcrumbs: [{ title: 'Activity log', href: audit.index() }],
};
