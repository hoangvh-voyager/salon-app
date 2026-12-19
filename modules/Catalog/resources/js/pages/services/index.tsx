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
import services from '@/routes/admin/services';
import type { Paginated } from '@/types';

type ServiceRow = {
    id: number;
    name: string;
    category: string | null;
    duration_minutes: number;
    price: number;
    is_active: boolean;
    can: { update: boolean; delete: boolean };
};

type Filters = { search: string; category: string; status: string };

type Props = {
    salon: { id: number; name: string } | null;
    services: Paginated<ServiceRow> | null;
    filters: Filters;
    categories: string[];
    can: { create: boolean };
};

// Kept as plain strings so the native select looks like the other inputs.
const selectClass =
    'h-10 rounded-md border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const price = new Intl.NumberFormat('vi-VN', {
    style: 'currency',
    currency: 'VND',
    maximumFractionDigits: 0,
});

export default function ServicesIndex({
    salon,
    services: page,
    filters,
    categories,
    can,
}: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [deleting, setDeleting] = useState<ServiceRow | null>(null);
    const firstRender = useRef(true);

    const apply = (next: Partial<Filters>) => {
        const query = { ...filters, ...next };

        router.get(
            services.index().url,
            {
                search: query.search || undefined,
                category: query.category || undefined,
                status: query.status || undefined,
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
        filters.category !== '' ||
        filters.status !== '';

    return (
        <>
            <Head title={t('Services')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title={t('Services')}
                    description={
                        salon
                            ? t(
                                  'What :salon sells, with the price and how long each one takes.',
                                  { salon: salon.name },
                              )
                            : t(
                                  'What a salon sells, with the price and how long each one takes.',
                              )
                    }
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={services.create()}>
                                    <Plus />
                                    {t('Add service')}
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
                                    htmlFor="service-search"
                                    className="sr-only"
                                >
                                    {t('Search services')}
                                </label>
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    id="service-search"
                                    type="search"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder={t(
                                        'Search by name or category',
                                    )}
                                    className="pl-9"
                                />
                            </div>
                            <label
                                htmlFor="category-filter"
                                className="sr-only"
                            >
                                {t('Filter by category')}
                            </label>
                            <select
                                id="category-filter"
                                value={filters.category}
                                onChange={(e) =>
                                    apply({ category: e.target.value })
                                }
                                className={selectClass}
                            >
                                <option value="">{t('All categories')}</option>
                                {categories.map((category) => (
                                    <option key={category} value={category}>
                                        {category}
                                    </option>
                                ))}
                            </select>
                            <label htmlFor="status-filter" className="sr-only">
                                {t('Filter by status')}
                            </label>
                            <select
                                id="status-filter"
                                value={filters.status}
                                onChange={(e) =>
                                    apply({ status: e.target.value })
                                }
                                className={selectClass}
                            >
                                <option value="">{t('Any status')}</option>
                                <option value="active">{t('On sale')}</option>
                                <option value="inactive">{t('Hidden')}</option>
                            </select>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-[13px] text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            {t('Service')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('Time')}
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            {t('Price')}
                                        </th>
                                        <th className="hidden px-4 py-3 font-medium md:table-cell">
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
                                    {page.data.map((service) => (
                                        <tr
                                            key={service.id}
                                            className="transition-colors duration-150 hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <span className="block truncate font-medium">
                                                    {service.name}
                                                </span>
                                                <span className="block truncate text-[13px] text-muted-foreground">
                                                    {service.category ??
                                                        t('No category')}
                                                </span>
                                            </td>
                                            <td className="tabular px-4 py-3 whitespace-nowrap">
                                                {t(':count min', {
                                                    count: service.duration_minutes,
                                                })}
                                            </td>
                                            <td className="tabular px-4 py-3 text-right whitespace-nowrap">
                                                {price.format(service.price)}
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                <Badge
                                                    variant={
                                                        service.is_active
                                                            ? 'secondary'
                                                            : 'outline'
                                                    }
                                                >
                                                    {service.is_active
                                                        ? t('On sale')
                                                        : t('Hidden')}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {(service.can.update ||
                                                    service.can.delete) && (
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
                                                                        name: service.name,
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
                                                            {service.can
                                                                .update && (
                                                                <DropdownMenuItem
                                                                    asChild
                                                                >
                                                                    <Link
                                                                        href={services.edit(
                                                                            service.id,
                                                                        )}
                                                                    >
                                                                        <Pencil />
                                                                        {t(
                                                                            'Edit',
                                                                        )}
                                                                    </Link>
                                                                </DropdownMenuItem>
                                                            )}
                                                            {service.can
                                                                .delete && (
                                                                <>
                                                                    <DropdownMenuSeparator />
                                                                    <DropdownMenuItem
                                                                        variant="destructive"
                                                                        onSelect={() =>
                                                                            setDeleting(
                                                                                service,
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
                                        {filtered
                                            ? t(
                                                  'No services match these filters',
                                              )
                                            : t('No services yet')}
                                    </p>
                                    <p className="max-w-sm text-sm text-muted-foreground">
                                        {filtered
                                            ? t(
                                                  'Try another name, or clear the filters.',
                                              )
                                            : t(
                                                  'Add what the salon sells so customers can book it.',
                                              )}
                                    </p>
                                </div>
                            )}
                        </div>

                        <Pagination page={page} noun={t('services')} />
                    </div>
                )}
            </div>

            <ConfirmDelete
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('Delete :name?', {
                    name: deleting?.name ?? t('this service'),
                })}
                description={
                    <>
                        {t(
                            'It is also taken off the staff who could do it. To stop selling it for a while, hide it instead.',
                        )}
                    </>
                }
                action={deleting ? services.destroy(deleting.id) : null}
                confirmLabel={t('Delete service')}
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

ServicesIndex.layout = {
    breadcrumbs: [{ title: 'Services', href: services.index() }],
};
