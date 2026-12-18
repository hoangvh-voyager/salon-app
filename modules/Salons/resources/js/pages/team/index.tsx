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
            <Head title="Team" />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title="Team"
                    description={
                        salon
                            ? `The people who sign in to ${salon.name}, and what each one can do.`
                            : 'The people who sign in to a salon, and what each one can do.'
                    }
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={team.create()}>
                                    <Plus />
                                    Add person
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
                                    Search the team
                                </label>
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    id="team-search"
                                    type="search"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Search by name or email"
                                    className="pl-9"
                                />
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50 text-[13px] text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            Person
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Role
                                        </th>
                                        <th className="w-12 px-4 py-3">
                                            <span className="sr-only">
                                                Actions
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
                                                            (you)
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
                                                    {salonRoleLabel(
                                                        member.role,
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
                                                                aria-label={`Actions for ${member.name}`}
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
                                                                        Edit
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
                                                                        Remove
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
                                        No one matches this search
                                    </p>
                                    <p className="max-w-sm text-sm text-muted-foreground">
                                        Try another name or email.
                                    </p>
                                </div>
                            )}
                        </div>

                        <Pagination page={page} noun="people" />
                    </div>
                )}
            </div>

            <ConfirmDelete
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={`Remove ${deleting?.name ?? 'this person'}?`}
                description={
                    <>
                        Their account is deleted and they can no longer sign in.
                        Their staff profile, if they have one, stays. This can't
                        be undone.
                    </>
                }
                action={deleting ? team.destroy(deleting.id) : null}
                confirmLabel="Remove person"
            />
        </>
    );
}

function NoSalon() {
    return (
        <div className="flex flex-col items-center gap-2 rounded-xl border bg-card px-6 py-16 text-center shadow-xs">
            <p className="font-medium">You don't work in a salon yet</p>
            <p className="max-w-sm text-sm text-muted-foreground">
                Ask the platform team to add your account to a salon. Super
                admins pick a salon to work in from the Salons page.
            </p>
        </div>
    );
}

TeamIndex.layout = {
    breadcrumbs: [{ title: 'Team', href: team.index() }],
};
