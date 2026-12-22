import { Link } from '@inertiajs/react';
import { AlertTriangle, Check, ChevronRight } from 'lucide-react';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { AlertWidget, TaskWidget } from '@/types';
import Panel from './panel';

/**
 * Setting up the salon: a meter of steps done and the steps left first.
 * Hidden by the page once every step is done.
 */
export function SetupCard({ tasks }: { tasks: TaskWidget[] }) {
    const { t } = useTranslation();
    const done = tasks.filter((task) => task.done).length;
    const ordered = [...tasks].sort((a, b) => Number(a.done) - Number(b.done));

    return (
        <Panel
            title={t('Set up your salon')}
            description={t(':done of :total steps done', {
                done,
                total: tasks.length,
            })}
        >
            <div
                className="h-2 overflow-hidden rounded-full bg-brand-soft"
                role="progressbar"
                aria-valuemin={0}
                aria-valuemax={tasks.length}
                aria-valuenow={done}
                aria-label={t('Set up your salon')}
            >
                <div
                    className="h-full rounded-full bg-primary"
                    style={{ width: `${(done / tasks.length) * 100}%` }}
                />
            </div>
            <ul className="-mx-2 flex flex-col">
                {ordered.map((task) => {
                    const body = (
                        <>
                            <span
                                className={cn(
                                    'flex size-6 shrink-0 items-center justify-center rounded-full border',
                                    task.done
                                        ? 'border-transparent bg-primary text-primary-foreground'
                                        : 'border-input bg-card',
                                )}
                                aria-hidden="true"
                            >
                                {task.done && <Check className="size-3.5" />}
                            </span>
                            <span
                                className={cn(
                                    'grow text-sm',
                                    task.done &&
                                        'text-muted-foreground line-through decoration-muted-foreground/40',
                                )}
                            >
                                {task.label}
                                <span className="sr-only">
                                    {task.done ? t('Done') : t('Not done')}
                                </span>
                            </span>
                            {!task.done && task.href && (
                                <ChevronRight
                                    className="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5"
                                    aria-hidden="true"
                                />
                            )}
                        </>
                    );

                    return (
                        <li key={task.key}>
                            {!task.done && task.href ? (
                                <Link
                                    href={task.href}
                                    className="group flex min-h-11 items-center gap-3 rounded-lg px-2 transition-colors hover:bg-muted"
                                >
                                    {body}
                                </Link>
                            ) : (
                                <div className="flex min-h-11 items-center gap-3 px-2">
                                    {body}
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </Panel>
    );
}

/** Things worth a look, each a link to where it can be fixed. */
export function AlertsCard({ alerts }: { alerts: AlertWidget[] }) {
    const { t } = useTranslation();

    return (
        <Panel title={t('Worth a look')}>
            <ul className="-mx-2 flex flex-col">
                {alerts.map((alert) => {
                    const body = (
                        <>
                            <AlertTriangle
                                className="size-4 shrink-0 text-amber-600 dark:text-amber-400"
                                aria-hidden="true"
                            />
                            <span className="grow text-sm">{alert.label}</span>
                            {alert.href && (
                                <ChevronRight
                                    className="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5"
                                    aria-hidden="true"
                                />
                            )}
                        </>
                    );

                    return (
                        <li key={alert.key}>
                            {alert.href ? (
                                <Link
                                    href={alert.href}
                                    className="group flex min-h-11 items-center gap-3 rounded-lg px-2 py-2 transition-colors hover:bg-muted"
                                >
                                    {body}
                                </Link>
                            ) : (
                                <div className="flex min-h-11 items-center gap-3 px-2 py-2">
                                    {body}
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </Panel>
    );
}
