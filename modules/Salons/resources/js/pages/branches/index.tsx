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
import branches from '@/routes/admin/branches';
import type { Paginated } from '@/types';

type BranchRow = {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
    is_active: boolean;
    can: { update: boolean; delete: boolean };
};

type Props = {
    salon: { id: number; name: string } | null;
    branches: Paginated<BranchRow> | null;
    filters: { search: string };
    can: { create: boolean };
};

export default function BranchesIndex({
    salon,
    branches: page,
    filters,
    can,
}: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [deleting, setDeleting] = useState<BranchRow | null>(null);
    const firstRender = useRef(true);

    // Search as you type, 300ms after the last key.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timer = setTimeout(
            () =>
                router.get(
                    branches.index().url,
                    { search: search || undefined },
                    {
                        preserveState: true,
                        preserveScroll: true,
                        replace: true,
                    },
                ),
            300,
        );

        return () => clearTimeout(timer);
    }, [search]);

    return (
        <>
            <Head title={t('Branches')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title={t('Branches')}
                    description={
                        salon
                            ? t('The places where :salon serves customers.', {
                                  salon: salon.name,
                              })
                            : t('The places where a salon serves customers.')
                    }
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={branches.create()}>
                                    <Plus />
                                    {t('Add branch')}
                                </Link>
                            </Button>
                        )
                    }
                />

                {page === null ? (
                    <NoSalon />
                ) : (
                    <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                        <div className="border-b p-4">
                            <div className="relative">
                                <label
                                    htmlFor="branch-search"
                                    className="sr-only"
                                >
                                    {t('Search branches')}
                                </label>
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    id="branch-search"
                                    type="search"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder={t('Search by name or address')}
                                    className="pl-9"
                                />
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-[13px] text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            {t('Branch')}
                                        </th>
                                        <th className="hidden px-4 py-3 font-medium md:table-cell">
                                            {t('Phone')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('Status')}
                                        </th>
                                        <th className="w-12 px-4 py-3">
                                            <span className="sr-only">
                                                {t('Actions')}
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {page.data.map((branch) => (
                                        <tr
                                            key={branch.id}
                                            className="transition-colors duration-150 hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <span className="block truncate font-medium">
                                                    {branch.name}
                                                </span>
                                                <span className="block truncate text-[13px] text-muted-foreground">
                                                    {branch.address ?? '—'}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {branch.phone ?? '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge
                                                    variant={
                                                        branch.is_active
                                                            ? 'secondary'
                                                            : 'outline'
                                                    }
                                                >
                                                    {branch.is_active
                                                        ? t('Open')
                                                        : t('Closed')}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {(branch.can.update ||
                                                    branch.can.delete) && (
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
                                                                        name: branch.name,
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
                                                            {branch.can
                                                                .update && (
                                                                <DropdownMenuItem
                                                                    asChild
                                                                >
                                                                    <Link
                                                                        href={branches.edit(
                                                                            branch.id,
                                                                        )}
                                                                    >
                                                                        <Pencil />
                                                                        {t(
                                                                            'Edit',
                                                                        )}
                                                                    </Link>
                                                                </DropdownMenuItem>
                                                            )}
                                                            {branch.can
                                                                .delete && (
                                                                <>
                                                                    <DropdownMenuSeparator />
                                                                    <DropdownMenuItem
                                                                        variant="destructive"
                                                                        onSelect={() =>
                                                                            setDeleting(
                                                                                branch,
                                                                            )
                                                                        }
                                                                    >
                                                                        <Trash2 />
                                                                        {t(
                                                                            'Delete',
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
                                        {t('No branches match this search')}
                                    </p>
                                    <p className="max-w-sm text-sm text-muted-foreground">
                                        {t('Try another name or address.')}
                                    </p>
                                </div>
                            )}
                        </div>

                        <Pagination page={page} noun={t('branches')} />
                    </div>
                )}
            </div>

            <ConfirmDelete
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('Delete :name?', {
                    name: deleting?.name ?? t('this branch'),
                })}
                description={
                    <>
                        {t(
                            "Staff in this branch stay in the salon without a branch. This can't be undone.",
                        )}
                    </>
                }
                action={deleting ? branches.destroy(deleting.id) : null}
                confirmLabel={t('Delete branch')}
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

BranchesIndex.layout = {
    breadcrumbs: [{ title: 'Branches', href: branches.index() }],
};
