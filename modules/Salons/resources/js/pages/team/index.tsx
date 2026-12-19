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
import team from '@/routes/admin/team';
import type { Paginated } from '@/types';
import { salonRoleLabel } from '../../lib/salon-roles';

type MemberRow = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    is_self: boolean;
    can: { update: boolean; delete: boolean };
};

type Props = {
    salon: { id: number; name: string } | null;
    members: Paginated<MemberRow> | null;
    filters: { search: string };
    can: { create: boolean };
};

export default function TeamIndex({
    salon,
    members: page,
    filters,
    can,
}: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [deleting, setDeleting] = useState<MemberRow | null>(null);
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
                    team.index().url,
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
            <Head title={t('Team')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title={t('Team')}
                    description={
                        salon
                            ? t(
                                  'The people who sign in to :salon, and what each one can do.',
                                  { salon: salon.name },
                              )
                            : t(
                                  'The people who sign in to a salon, and what each one can do.',
                              )
                    }
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={team.create()}>
                                    <Plus />
                                    {t('Add person')}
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
                                    htmlFor="team-search"
                                    className="sr-only"
                                >
                                    {t('Search the team')}
                                </label>
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    id="team-search"
                                    type="search"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder={t('Search by name or email')}
                                    className="pl-9"
                                />
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-[13px] text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            {t('Person')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('Role')}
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
                                                <span className="block truncate font-medium">
                                                    {member.name}
                                                    {member.is_self && (
                                                        <span className="ml-1.5 font-normal text-muted-foreground">
                                                            {t('(you)')}
                                                        </span>
                                                    )}
                                                </span>
                                                <span className="block truncate text-[13px] text-muted-foreground">
                                                    {member.email}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge
                                                    variant={
                                                        member.role ===
                                                        'salon-owner'
                                                            ? 'secondary'
                                                            : 'outline'
                                                    }
                                                >
                                                    {t(
                                                        salonRoleLabel(
                                                            member.role,
                                                        ),
                                                    )}
                                                </Badge>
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
                                                                        href={team.edit(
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
                                        {t('No one matches this search')}
                                    </p>
                                    <p className="max-w-sm text-sm text-muted-foreground">
                                        {t('Try another name or email.')}
                                    </p>
                                </div>
                            )}
                        </div>

                        <Pagination page={page} noun={t('people')} />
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
                        {t(
                            "Their account is deleted and they can no longer sign in. Their staff profile, if they have one, stays. This can't be undone.",
                        )}
                    </>
                }
                action={deleting ? team.destroy(deleting.id) : null}
                confirmLabel={t('Remove person')}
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

TeamIndex.layout = {
    breadcrumbs: [{ title: 'Team', href: team.index() }],
};
