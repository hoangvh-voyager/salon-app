import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    ChevronsUpDown,
    MoreHorizontal,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import ConfirmDelete from '@/components/admin/confirm-delete';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import RoleBadge, { roleLabel } from '@/components/admin/role-badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import users from '@/routes/admin/users';
import type { Paginated } from '@/types';

type UserRow = {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    created_at: string | null;
    roles: string[];
    can: { update: boolean; delete: boolean };
};

type Filters = {
    search: string;
    role: string;
    sort: 'name' | 'email' | 'created_at';
    direction: 'asc' | 'desc';
};

type Props = {
    users: Paginated<UserRow>;
    filters: Filters;
    roles: string[];
    can: { create: boolean };
};

const ALL_ROLES = '__all';

export default function UsersIndex({
    users: page,
    filters,
    roles,
    can,
}: Props) {
    const getInitials = useInitials();
    const [search, setSearch] = useState(filters.search);
    const [deleting, setDeleting] = useState<UserRow | null>(null);
    const firstRender = useRef(true);
    const { t, intlLocale } = useTranslation();
    const dateFormat = new Intl.DateTimeFormat(intlLocale, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

    const apply = (next: Partial<Filters>) => {
        const query = { ...filters, ...next };

        router.get(
            users.index().url,
            {
                search: query.search || undefined,
                role: query.role || undefined,
                sort: query.sort === 'created_at' ? undefined : query.sort,
                direction:
                    query.direction === 'desc' ? undefined : query.direction,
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

    const sortBy = (column: Filters['sort']) =>
        apply({
            sort: column,
            direction:
                filters.sort === column && filters.direction === 'asc'
                    ? 'desc'
                    : 'asc',
        });

    const filtered = filters.search !== '' || filters.role !== '';

    return (
        <>
            <Head title={t('Users')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title={t('Users')}
                    description={t(
                        'Everyone who can sign in to this admin, and the roles that decide what they can do.',
                    )}
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={users.create()}>
                                    <Plus />
                                    {t('Add user')}
                                </Link>
                            </Button>
                        )
                    }
                />

                <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                    <div className="flex flex-col gap-3 border-b p-4 sm:flex-row sm:items-center">
                        <div className="relative flex-1">
                            <label htmlFor="user-search" className="sr-only">
                                {t('Search users')}
                            </label>
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                id="user-search"
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('Search by name or email')}
                                className="pl-9"
                            />
                        </div>

                        <div className="flex items-center gap-2">
                            <label htmlFor="role-filter" className="sr-only">
                                {t('Filter by role')}
                            </label>
                            <Select
                                value={filters.role || ALL_ROLES}
                                onValueChange={(value) =>
                                    apply({
                                        role: value === ALL_ROLES ? '' : value,
                                    })
                                }
                            >
                                <SelectTrigger
                                    id="role-filter"
                                    className="h-10 w-full sm:w-44"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL_ROLES}>
                                        {t('All roles')}
                                    </SelectItem>
                                    {roles.map((role) => (
                                        <SelectItem key={role} value={role}>
                                            {t(roleLabel(role))}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            {filtered && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setSearch('');
                                        apply({ search: '', role: '' });
                                    }}
                                >
                                    <X />
                                    {t('Clear')}
                                </Button>
                            )}
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50 text-[13px] text-muted-foreground">
                                <tr>
                                    <SortHeader
                                        label={t('Name')}
                                        column="name"
                                        filters={filters}
                                        onSort={sortBy}
                                    />
                                    <th className="px-4 py-3 font-medium">
                                        {t('Roles')}
                                    </th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">
                                        {t('Status')}
                                    </th>
                                    <SortHeader
                                        label={t('Joined')}
                                        column="created_at"
                                        filters={filters}
                                        onSort={sortBy}
                                        className="hidden md:table-cell"
                                    />
                                    <th className="w-12 px-4 py-3">
                                        <span className="sr-only">
                                            {t('Actions')}
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {page.data.map((user) => (
                                    <tr
                                        key={user.id}
                                        className="transition-colors duration-150 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-3">
                                                <Avatar className="size-9">
                                                    <AvatarFallback className="bg-secondary text-[13px] font-medium">
                                                        {getInitials(user.name)}
                                                    </AvatarFallback>
                                                </Avatar>
                                                <div className="min-w-0">
                                                    {user.can.update ? (
                                                        <Link
                                                            href={users.edit(
                                                                user.id,
                                                            )}
                                                            className="block truncate font-medium underline-offset-4 hover:underline"
                                                        >
                                                            {user.name}
                                                        </Link>
                                                    ) : (
                                                        <span className="block truncate font-medium">
                                                            {user.name}
                                                        </span>
                                                    )}
                                                    <span className="block truncate text-[13px] text-muted-foreground">
                                                        {user.email}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap gap-1.5">
                                                {user.roles.length > 0 ? (
                                                    user.roles.map((role) => (
                                                        <RoleBadge
                                                            key={role}
                                                            role={role}
                                                        />
                                                    ))
                                                ) : (
                                                    <span className="text-[13px] text-muted-foreground">
                                                        {t('No role')}
                                                    </span>
                                                )}
                                            </div>
                                        </td>
                                        <td className="hidden px-4 py-3 md:table-cell">
                                            <span className="inline-flex items-center gap-2 text-[13px]">
                                                <span
                                                    aria-hidden="true"
                                                    className={cn(
                                                        'size-1.5 rounded-full',
                                                        user.email_verified_at
                                                            ? 'bg-success'
                                                            : 'bg-chart-2',
                                                    )}
                                                />
                                                {user.email_verified_at
                                                    ? t('Verified')
                                                    : t('Email not verified')}
                                            </span>
                                        </td>
                                        <td className="tabular hidden px-4 py-3 text-[13px] whitespace-nowrap text-muted-foreground md:table-cell">
                                            {user.created_at &&
                                                dateFormat.format(
                                                    new Date(user.created_at),
                                                )}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {(user.can.update ||
                                                user.can.delete) && (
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
                                                                    name: user.name,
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
                                                        {user.can.update && (
                                                            <DropdownMenuItem
                                                                asChild
                                                            >
                                                                <Link
                                                                    href={users.edit(
                                                                        user.id,
                                                                    )}
                                                                >
                                                                    <Pencil />
                                                                    {t('Edit')}
                                                                </Link>
                                                            </DropdownMenuItem>
                                                        )}
                                                        {user.can.update &&
                                                            user.can.delete && (
                                                                <DropdownMenuSeparator />
                                                            )}
                                                        {user.can.delete && (
                                                            <DropdownMenuItem
                                                                variant="destructive"
                                                                onSelect={() =>
                                                                    setDeleting(
                                                                        user,
                                                                    )
                                                                }
                                                            >
                                                                <Trash2 />
                                                                {t('Delete')}
                                                            </DropdownMenuItem>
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
                                        ? t('No users match these filters')
                                        : t('No users yet')}
                                </p>
                                <p className="max-w-sm text-sm text-muted-foreground">
                                    {filtered
                                        ? t(
                                              'Try another name or email, or clear the filters.',
                                          )
                                        : t(
                                              'Add the first user to give someone access.',
                                          )}
                                </p>
                            </div>
                        )}
                    </div>

                    <Pagination page={page} noun={t('users')} />
                </div>
            </div>

            <ConfirmDelete
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('Delete :name?', {
                    name: deleting?.name ?? t('this user'),
                })}
                description={t(
                    ":email loses access right away. This can't be undone.",
                    { email: deleting?.email ?? '' },
                )}
                action={deleting ? users.destroy(deleting.id) : null}
                confirmLabel={t('Delete user')}
            />
        </>
    );
}

function SortHeader({
    label,
    column,
    filters,
    onSort,
    className,
}: {
    label: string;
    column: Filters['sort'];
    filters: Filters;
    onSort: (column: Filters['sort']) => void;
    className?: string;
}) {
    const active = filters.sort === column;
    const Icon = !active
        ? ChevronsUpDown
        : filters.direction === 'asc'
          ? ArrowUp
          : ArrowDown;

    return (
        <th
            className={cn('px-4 py-3 font-medium', className)}
            aria-sort={
                active
                    ? filters.direction === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : 'none'
            }
        >
            <button
                type="button"
                onClick={() => onSort(column)}
                className={cn(
                    '-mx-1 inline-flex items-center gap-1 rounded px-1 transition-colors hover:text-foreground',
                    active && 'text-foreground',
                )}
            >
                {label}
                <Icon className="size-3.5" />
            </button>
        </th>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Users', href: users.index() }],
};
