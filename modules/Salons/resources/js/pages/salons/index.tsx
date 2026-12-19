import { Head, Link, router } from '@inertiajs/react';
import {
    LogIn,
    MoreHorizontal,
    Pencil,
    Plus,
    Search,
    Trash2,
} from 'lucide-react';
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
import salons from '@/routes/admin/salons';
import type { Paginated } from '@/types';

type SalonRow = {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
    is_active: boolean;
    branches_count: number;
    members_count: number;
    is_current: boolean;
    can: { update: boolean; delete: boolean; select: boolean };
};

type Props = {
    salons: Paginated<SalonRow>;
    filters: { search: string };
    can: { create: boolean };
};

export default function SalonsIndex({ salons: page, filters, can }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [deleting, setDeleting] = useState<SalonRow | null>(null);
    const firstRender = useRef(true);
    const { t } = useTranslation();

    // Search as you type, 300ms after the last key.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timer = setTimeout(
            () =>
                router.get(
                    salons.index().url,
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

    const select = (salon: SalonRow) =>
        router.visit(salons.select(salon.id), { preserveScroll: true });

    return (
        <>
            <Head title={t('Salons')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title={t('Salons')}
                    description={t(
                        'Every shop on the platform. Each salon only sees its own branches, services and staff.',
                    )}
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={salons.create()}>
                                    <Plus />
                                    {t('Add salon')}
                                </Link>
                            </Button>
                        )
                    }
                />

                <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                    <div className="border-b p-4">
                        <div className="relative">
                            <label htmlFor="salon-search" className="sr-only">
                                {t('Search salons')}
                            </label>
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                id="salon-search"
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('Search by name or phone')}
                                className="pl-9"
                            />
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50 text-[13px] text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        {t('Salon')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {t('Branches')}
                                    </th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">
                                        {t('People')}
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
                                {page.data.map((salon) => (
                                    <tr
                                        key={salon.id}
                                        className="transition-colors duration-150 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-3">
                                            <span className="block truncate font-medium">
                                                {salon.name}
                                            </span>
                                            <span className="block truncate text-[13px] text-muted-foreground">
                                                {[salon.phone, salon.address]
                                                    .filter(Boolean)
                                                    .join(' · ') || '—'}
                                            </span>
                                        </td>
                                        <td className="tabular px-4 py-3">
                                            {salon.branches_count}
                                        </td>
                                        <td className="tabular hidden px-4 py-3 md:table-cell">
                                            {salon.members_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap gap-1.5">
                                                <Badge
                                                    variant={
                                                        salon.is_active
                                                            ? 'secondary'
                                                            : 'outline'
                                                    }
                                                >
                                                    {salon.is_active
                                                        ? t('Active')
                                                        : t('Switched off')}
                                                </Badge>
                                                {salon.is_current && (
                                                    <Badge>
                                                        {t('Working here')}
                                                    </Badge>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {(salon.can.update ||
                                                salon.can.delete ||
                                                salon.can.select) && (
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
                                                                    name: salon.name,
                                                                },
                                                            )}
                                                        >
                                                            <MoreHorizontal />
                                                        </Button>
                                                    </DropdownMenuTrigger>
                                                    <DropdownMenuContent
                                                        align="end"
                                                        className="w-48"
                                                    >
                                                        {salon.can.select &&
                                                            !salon.is_current && (
                                                                <DropdownMenuItem
                                                                    onSelect={() =>
                                                                        select(
                                                                            salon,
                                                                        )
                                                                    }
                                                                >
                                                                    <LogIn />
                                                                    {t(
                                                                        'Work in this salon',
                                                                    )}
                                                                </DropdownMenuItem>
                                                            )}
                                                        {salon.can.update && (
                                                            <DropdownMenuItem
                                                                asChild
                                                            >
                                                                <Link
                                                                    href={salons.edit(
                                                                        salon.id,
                                                                    )}
                                                                >
                                                                    <Pencil />
                                                                    {t('Edit')}
                                                                </Link>
                                                            </DropdownMenuItem>
                                                        )}
                                                        {salon.can.delete && (
                                                            <>
                                                                <DropdownMenuSeparator />
                                                                <DropdownMenuItem
                                                                    variant="destructive"
                                                                    onSelect={() =>
                                                                        setDeleting(
                                                                            salon,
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
                                    {filters.search
                                        ? t('No salons match this search')
                                        : t('No salons yet')}
                                </p>
                                <p className="max-w-sm text-sm text-muted-foreground">
                                    {filters.search
                                        ? t('Try another name or phone number.')
                                        : t(
                                              'Add the first salon to start taking bookings.',
                                          )}
                                </p>
                            </div>
                        )}
                    </div>

                    <Pagination page={page} noun={t('salons')} />
                </div>
            </div>

            <ConfirmDelete
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('Delete :name?', {
                    name: deleting?.name ?? t('this salon'),
                })}
                description={t(
                    "Its branches, services and staff profiles are deleted too. This can't be undone.",
                )}
                action={deleting ? salons.destroy(deleting.id) : null}
                confirmLabel={t('Delete salon')}
            />
        </>
    );
}

SalonsIndex.layout = {
    breadcrumbs: [{ title: 'Salons', href: salons.index() }],
};
