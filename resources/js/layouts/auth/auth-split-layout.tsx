import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { useTranslation } from '@/lib/i18n';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Every auth page (sign in, reset password, verify email, 2FA) uses this
 * layout: the form on the left, a live preview of the admin on the right.
 */
export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;
    const { t } = useTranslation();

    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
            <div className="flex flex-col px-6 py-8 sm:px-10 lg:px-14">
                <Link
                    href={home()}
                    className="enter inline-flex w-fit items-center gap-2.5 rounded-md font-semibold tracking-tight"
                >
                    <span className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                        <AppLogoIcon className="size-5 fill-current" />
                    </span>
                    {name}
                </Link>

                <main className="flex flex-1 items-center py-12">
                    <div className="mx-auto w-full max-w-[400px]">
                        <div
                            className="enter mb-8 space-y-2"
                            style={{ '--enter-step': 1 } as React.CSSProperties}
                        >
                            <h1 className="text-[28px] leading-tight font-semibold tracking-tight text-balance">
                                {title ? t(title) : null}
                            </h1>
                            {description && (
                                <p className="text-[15px] leading-relaxed text-muted-foreground">
                                    {t(description)}
                                </p>
                            )}
                        </div>
                        <div
                            className="enter"
                            style={{ '--enter-step': 2 } as React.CSSProperties}
                        >
                            {children}
                        </div>
                    </div>
                </main>

                <p className="text-[13px] text-muted-foreground">
                    © {new Date().getFullYear()} {name}
                </p>
            </div>

            <AdminPreview />
        </div>
    );
}

const previewRows = [
    {
        name: 'Linh Trần',
        email: 'linh@salon.example',
        role: 'Salon owner',
        on: true,
    },
    {
        name: 'Minh Phạm',
        email: 'minh@salon.example',
        role: 'Receptionist',
        on: true,
    },
    {
        name: 'An Nguyễn',
        email: 'an@salon.example',
        role: 'Technician',
        on: false,
    },
];

const previewPermissions = [
    { label: 'View services', on: true },
    { label: 'Add services', on: true },
    { label: 'Edit services', on: true },
    { label: 'Delete services', on: false },
];

/**
 * A still picture of the admin, drawn in HTML so it stays sharp and follows
 * the theme. Decorative: screen readers skip it.
 */
function AdminPreview() {
    const { t } = useTranslation();

    return (
        <aside
            aria-hidden="true"
            className="relative hidden overflow-hidden bg-[oklch(0.22_0.02_178)] lg:flex lg:flex-col lg:justify-center lg:px-14 xl:px-20 dark:bg-[oklch(0.2_0.015_178)]"
        >
            <div
                className="pointer-events-none absolute inset-0 opacity-[0.07]"
                style={{
                    backgroundImage:
                        'linear-gradient(to right, white 1px, transparent 1px), linear-gradient(to bottom, white 1px, transparent 1px)',
                    backgroundSize: '48px 48px',
                    maskImage:
                        'radial-gradient(ellipse 80% 70% at 60% 45%, black 30%, transparent 75%)',
                }}
            />

            <div className="relative mx-auto w-full max-w-[560px]">
                <p
                    className="enter mb-8 max-w-[26ch] text-[32px] leading-[1.15] font-semibold tracking-tight text-balance text-white"
                    style={{ '--enter-step': 2 } as React.CSSProperties}
                >
                    {t('Your salon team, each with the right access.')}
                </p>

                <div
                    className="enter overflow-hidden rounded-2xl border border-white/10 bg-white text-[oklch(0.21_0.012_70)] shadow-[0_30px_80px_-20px_rgb(0_0_0/0.55)]"
                    style={{ '--enter-step': 3 } as React.CSSProperties}
                >
                    <div className="flex items-center justify-between border-b border-[oklch(0.9_0.006_85)] px-5 py-3.5">
                        <span className="text-sm font-semibold">
                            {t('Team')}
                        </span>
                        <span className="rounded-md bg-[oklch(0.5_0.095_178)] px-2.5 py-1 text-xs font-medium text-white">
                            {t('Add member')}
                        </span>
                    </div>
                    <ul className="divide-y divide-[oklch(0.92_0.006_85)]">
                        {previewRows.map((row) => (
                            <li
                                key={row.email}
                                className="flex items-center gap-3 px-5 py-3"
                            >
                                <span className="flex size-8 items-center justify-center rounded-full bg-[oklch(0.955_0.005_85)] text-xs font-medium">
                                    {row.name
                                        .split(' ')
                                        .map((p) => p[0])
                                        .join('')}
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-[13px] font-medium">
                                        {row.name}
                                    </span>
                                    <span className="block truncate text-xs text-[oklch(0.47_0.012_70)]">
                                        {row.email}
                                    </span>
                                </span>
                                <span className="rounded-full border border-[oklch(0.9_0.006_85)] px-2 py-0.5 text-xs">
                                    {t(row.role)}
                                </span>
                                <span
                                    className={
                                        'size-1.5 rounded-full ' +
                                        (row.on
                                            ? 'bg-[oklch(0.52_0.12_150)]'
                                            : 'bg-[oklch(0.65_0.12_70)]')
                                    }
                                />
                            </li>
                        ))}
                    </ul>
                </div>

                <div
                    className="enter mt-4 ml-auto w-[78%] rounded-2xl border border-white/10 bg-white/[0.06] p-4 text-white backdrop-blur-sm"
                    style={{ '--enter-step': 4 } as React.CSSProperties}
                >
                    <div className="mb-3 flex items-center justify-between">
                        <span className="text-[13px] font-medium">
                            {t('Receptionist')}
                        </span>
                        <span className="text-xs text-white/60">
                            {t(':count of :total permissions', {
                                count: 3,
                                total: 4,
                            })}
                        </span>
                    </div>
                    <div className="grid grid-cols-2 gap-2">
                        {previewPermissions.map((permission) => (
                            <span
                                key={permission.label}
                                className={
                                    'flex items-center gap-2 rounded-lg border px-2.5 py-2 text-xs ' +
                                    (permission.on
                                        ? 'border-[oklch(0.74_0.11_178)]/60 bg-[oklch(0.74_0.11_178)]/15'
                                        : 'border-white/10 text-white/55')
                                }
                            >
                                <span
                                    className={
                                        'flex size-3.5 items-center justify-center rounded-[4px] border ' +
                                        (permission.on
                                            ? 'border-[oklch(0.74_0.11_178)] bg-[oklch(0.74_0.11_178)]'
                                            : 'border-white/30')
                                    }
                                >
                                    {permission.on && (
                                        <svg
                                            viewBox="0 0 12 12"
                                            className="size-2.5 text-[oklch(0.2_0.03_178)]"
                                        >
                                            <path
                                                d="M2.5 6.2 5 8.5l4.5-5"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="1.8"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            />
                                        </svg>
                                    )}
                                </span>
                                {t(permission.label)}
                            </span>
                        ))}
                    </div>
                </div>
            </div>
        </aside>
    );
}
