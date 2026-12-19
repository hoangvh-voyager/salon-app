import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import PageHeader from '@/components/admin/page-header';
import RoleBadge from '@/components/admin/role-badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/lib/i18n';
import { dashboard } from '@/routes';
import users from '@/routes/admin/users';

type Props = {
    stats: {
        users: number;
        newThisWeek: number;
        unverified: number;
        roles: number;
    } | null;
    recentUsers: {
        id: number;
        name: string;
        email: string;
        roles: string[];
        created_at: string | null;
    }[];
};

function ago(iso: string | null, locale: string, today: string): string {
    if (!iso) {
        return '';
    }

    const days = Math.round(
        (new Date(iso).getTime() - Date.now()) / 86_400_000,
    );

    return Math.abs(days) < 1
        ? today
        : new Intl.RelativeTimeFormat(locale, { numeric: 'auto' }).format(
              days,
              'day',
          );
}

export default function Dashboard({ stats, recentUsers }: Props) {
    const { auth } = usePage().props;
    const getInitials = useInitials();
    const { t, intlLocale } = useTranslation();

    return (
        <>
            <Head title={t('Dashboard')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-8 p-4 md:p-8">
                <PageHeader
                    title={t('Hello, :name', { name: auth.user.name })}
                    description={
                        stats
                            ? t(
                                  'Here is who has access to the admin right now.',
                              )
                            : t(
                                  'You are signed in. Ask an admin if you need access to more pages.',
                              )
                    }
                />

                {stats && (
                    <>
                        <dl className="grid gap-px overflow-hidden rounded-xl border bg-border sm:grid-cols-2 lg:grid-cols-4">
                            <Stat
                                label={t('Users')}
                                value={stats.users}
                                locale={intlLocale}
                            />
                            <Stat
                                label={t('Joined in the last 7 days')}
                                value={stats.newThisWeek}
                                locale={intlLocale}
                            />
                            <Stat
                                label={t('Email not verified')}
                                value={stats.unverified}
                                locale={intlLocale}
                            />
                            <Stat
                                label={t('Roles')}
                                value={stats.roles}
                                locale={intlLocale}
                            />
                        </dl>

                        <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
                            <div className="flex items-center justify-between border-b px-5 py-4">
                                <h2 className="font-medium">
                                    {t('Newest users')}
                                </h2>
                                <Link
                                    href={users.index()}
                                    className="group inline-flex items-center gap-1 text-sm font-medium text-brand-strong dark:text-brand"
                                >
                                    {t('See all users')}
                                    <ArrowRight className="size-4 transition-transform duration-150 group-hover:translate-x-0.5" />
                                </Link>
                            </div>
                            <ul className="divide-y">
                                {recentUsers.map((user) => (
                                    <li
                                        key={user.id}
                                        className="flex items-center gap-3 px-5 py-3"
                                    >
                                        <Avatar className="size-9">
                                            <AvatarFallback className="bg-secondary text-[13px] font-medium">
                                                {getInitials(user.name)}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">
                                                {user.name}
                                            </p>
                                            <p className="truncate text-[13px] text-muted-foreground">
                                                {user.email}
                                            </p>
                                        </div>
                                        <div className="hidden gap-1.5 sm:flex">
                                            {user.roles.map((role) => (
                                                <RoleBadge
                                                    key={role}
                                                    role={role}
                                                />
                                            ))}
                                        </div>
                                        <span className="w-24 text-right text-[13px] text-muted-foreground">
                                            {ago(
                                                user.created_at,
                                                intlLocale,
                                                t('today'),
                                            )}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    </>
                )}
            </div>
        </>
    );
}

function Stat({
    label,
    value,
    locale,
}: {
    label: string;
    value: number;
    locale: string;
}) {
    return (
        <div className="bg-card px-5 py-5">
            <dt className="text-[13px] font-medium text-muted-foreground">
                {label}
            </dt>
            <dd className="tabular mt-2 text-3xl font-semibold tracking-tight">
                {value.toLocaleString(locale)}
            </dd>
        </div>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
