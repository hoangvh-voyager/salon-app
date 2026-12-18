import { Head, Link, router } from '@inertiajs/react';
import { MoreHorizontal, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import ConfirmDelete from '@/components/admin/confirm-delete';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/lib/i18n';
import staffRoutes from '@/routes/admin/staff';
import type { Paginated } from '@/types';
import { positionLabel } from '../../lib/positions';

type StaffRow = {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    position: string;
    branch: string | null;
    services_count: number;
    is_active: boolean;
    can: { update: boolean; delete: boolean };
};

type Filters = { search: string; position: string; branch: number | null };

type Props = {
    salon: { id: number; name: string } | null;
    staff: Paginated<StaffRow> | null;
    filters: Filters;
    positions: string[];
    branches: { id: number; name: string }[];
    can: { create: boolean };
};

// Kept as a plain string so the native select looks like the other inputs.
const selectClass =
    'h-10 rounded-md border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

export default function StaffIndex({
    salon,
    staff: page,
    filters,
    positions,
    branches,
    can,
}: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [deleting, setDeleting] = useState<StaffRow | null>(null);
    const firstRender = useRef(true);

    const apply = (next: Partial<Filters>) => {
        const query = { ...filters, ...next };

        router.get(
            staffRoutes.index().url,
            {
                search: query.search || undefined,
                position: query.position || undefined,
                branch: query.branch ?? undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    // Search as you type, 300ms after the last key.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timer = setTimeout(() => apply({ search }), 300);

        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const filtered =
        filters.search !== '' ||
        filters.position !== '' ||
        filters.branch !== null;

    return (
        <>
            <Head title={t('Staff')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title={t('Staff')}
                    description={
                        salon
                            ? t(
                                  'The people who work at :salon, where they work and what they can do.',
                                  { salon: salon.name },
                              )
                            : t(
                                  'The people who work in a salon, where they work and what they can do.',
                              )
                    }
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={staffRoutes.create()}>
                                    <Plus />
                                    {t('Add staff member')}
                                </Link>
                            </Button>
                        )
                    }
                />

                {page === null ? (
                    <NoSalon />
                ) : (
                    <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                        <div className="flex flex-col gap-3 border-b p-4 sm:flex-row sm:items-center">
                            <div className="relative flex-1">
                                <label
                                    htmlFor="staff-search"
                                    className="sr-only"
                                >
                                    {t('Search staff')}
                                </label>
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    id="staff-search"
                                    type="search"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder={t(
                                        'Search by name, phone or email',
                                    )}
                                    className="pl-9"
                                />
                            </div>
                            <label
                                htmlFor="position-filter"
                                className="sr-only"
                            >
                                {t('Filter by job')}
                            </label>
                            <select
                                id="position-filter"
                                value={filters.position}
                                onChange={(e) =>
                                    apply({ position: e.target.value })
                                }
                                className={selectClass}
                            >
                                <option value="">{t('All jobs')}</option>
                                {positions.map((position) => (
                                    <option key={position} value={position}>
                                        {positionLabel(position)}
                                    </option>
                                ))}
                            </select>
                            {branches.length > 1 && (
                                <>
                                    <label
                                        htmlFor="branch-filter"
                                        className="sr-only"
                                    >
                                        {t('Filter by branch')}
                                    </label>
                                    <select
                                        id="branch-filter"
                                        value={filters.branch ?? ''}
                                        onChange={(e) =>
                                            apply({
                                                branch:
                                                    e.target.value === ''
                                                        ? null
                                                        : Number(
                                                              e.target.value,
                                                          ),
                                            })
                                        }
                                        className={selectClass}
                                    >
                                        <option value="">
                                            {t('All branches')}
                                        </option>
                                        {branches.map((branch) => (
                                            <option
                                                key={branch.id}
                                                value={branch.id}
                                            >
                                                {branch.name}
                                            </option>
                                        ))}
                                    </select>
                                </>
                            )}
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-[13px] text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            {t('Name')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('Job')}
                                        </th>
                                        <th className="hidden px-4 py-3 font-medium md:table-cell">
                                            {t('Branch')}
                                        </th>
                                        <th className="hidden px-4 py-3 font-medium md:table-cell">
                                            {t('Services')}
                                        </th>
                                        <th className="w-12 px-4 py-3">
                                            <span className="sr-only">
                                                {t('Actions')}
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {page.data.map((member) => (
                                        <tr
                                            key={member.id}
                                            className="transition-colors duration-150 hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <span className="flex items-center gap-2 font-medium">
                                                    <span className="truncate">
                                                        {member.name}
                                                    </span>
                                                    {!member.is_active && (
                                                        <Badge variant="outline">
                                                            {t('Left')}
                                                        </Badge>
                                                    )}
                                                </span>
                                                <span className="block truncate text-[13px] text-muted-foreground">
                                                    {member.phone ??
                                                        member.email ??
                                                        '—'}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                {positionLabel(member.position)}
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {member.branch ?? '—'}
                                            </td>
                                            <td className="tabular hidden px-4 py-3 md:table-cell">
                                                {member.services_count}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {(member.can.update ||
                                                    member.can.delete) && (
                                                    <DropdownMenu>
                                                        <DropdownMenuTrigger
                                                            asChild
                                                        >
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                aria-label={t(
                                                                    'Actions for :name',
                                                                    {
                                                                        name: member.name,
                                                                    },
                                                                )}
                                                            >
                                                                <MoreHorizontal />
                                                            </Button>
                                                        </DropdownMenuTrigger>
                                                        <DropdownMenuContent
                                                            align="end"
                                                            className="w-40"
                                                        >
                                                            {member.can
                                                                .update && (
                                                                <DropdownMenuItem
                                                                    asChild
                                                                >
                                                                    <Link
                                                                        href={staffRoutes.edit(
                                                                            member.id,
                                                                        )}
                                                                    >
                                                                        <Pencil />
                                                                        {t(
                                                                            'Edit',
                                                                        )}
                                                                    </Link>
                                                                </DropdownMenuItem>
                                                            )}
                                                            {member.can
                                                                .delete && (
                                                                <>
                                                                    <DropdownMenuSeparator />
                                                                    <DropdownMenuItem
                                                                        variant="destructive"
                                                                        onSelect={() =>
                                                                            setDeleting(
                                                                                member,
                                                                            )
                                                                        }
                                                                    >
                                                                        <Trash2 />
                                                                        {t(
                                                                            'Remove',
                                                                        )}
                                                                    </DropdownMenuItem>
                                                                </>
                                                            )}
                                                        </DropdownMenuContent>
                                                    </DropdownMenu>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>

                            {page.data.length === 0 && (
                                <div className="flex flex-col items-center gap-2 px-6 py-16 text-center">
                                    <p className="font-medium">
                                        {filtered
                                            ? t('No one matches these filters')
                                            : t('No staff yet')}
                                    </p>
                                    <p className="max-w-sm text-sm text-muted-foreground">
                                        {filtered
                                            ? t(
                                                  'Try another name, or clear the filters.',
                                              )
                                            : t(
                                                  'Add the people who work here, then pick the services each one can do.',
                                              )}
                                    </p>
                                </div>
                            )}
                        </div>

                        <Pagination page={page} noun={t('staff')} />
                    </div>
                )}
            </div>

            <ConfirmDelete
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('Remove :name?', {
                    name: deleting?.name ?? t('this person'),
                })}
                description={
                    <>
                        Their profile is deleted. If they only left the salon,
                        mark them as no longer working here instead.
                    </>
                }
                action={deleting ? staffRoutes.destroy(deleting.id) : null}
                confirmLabel={t('Remove')}
            />
        </>
    );
}

function NoSalon() {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col items-center gap-2 rounded-xl border bg-card px-6 py-16 text-center shadow-xs">
            <p className="font-medium">{t("You don't work in a salon yet")}</p>
            <p className="max-w-sm text-sm text-muted-foreground">
                {t(
                    'Ask the platform team to add your account to a salon. Super admins pick a salon to work in from the Salons page.',
                )}
            </p>
        </div>
    );
}

StaffIndex.layout = {
    breadcrumbs: [{ title: 'Staff', href: staffRoutes.index() }],
};
