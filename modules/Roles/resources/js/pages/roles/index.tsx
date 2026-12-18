import { Head, Link } from '@inertiajs/react';
import { Lock, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDelete from '@/components/admin/confirm-delete';
import PageHeader from '@/components/admin/page-header';
import RoleBadge, { roleLabel } from '@/components/admin/role-badge';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';
import roles from '@/routes/admin/roles';

type RoleRow = {
    id: number;
    name: string;
    permissions_count: number;
    users_count: number;
    is_system: boolean;
    can: { update: boolean; delete: boolean };
};

type Props = {
    roles: RoleRow[];
    can: { create: boolean };
};

export default function RolesIndex({ roles: rows, can }: Props) {
    const [deleting, setDeleting] = useState<RoleRow | null>(null);
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Roles & permissions')} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <PageHeader
                    title={t('Roles & permissions')}
                    description={t(
                        'A role is a named set of permissions. Give people roles on the Users page; the super admin role always has every permission.',
                    )}
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={roles.create()}>
                                    <Plus />
                                    {t('Add role')}
                                </Link>
                            </Button>
                        )
                    }
                />

                <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50 text-[13px] text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        {t('Role')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {t('Permissions')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {t('People')}
                                    </th>
                                    <th className="w-28 px-4 py-3">
                                        <span className="sr-only">
                                            {t('Actions')}
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {rows.map((role) => (
                                    <tr
                                        key={role.id}
                                        className="transition-colors duration-150 hover:bg-muted/40"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-2">
                                                <RoleBadge role={role.name} />
                                                {role.is_system && (
                                                    <span className="inline-flex items-center gap-1 text-[13px] text-muted-foreground">
                                                        <Lock
                                                            className="size-3"
                                                            aria-hidden="true"
                                                        />
                                                        {t('System')}
                                                    </span>
                                                )}
                                            </div>
                                        </td>
                                        <td className="tabular px-4 py-3">
                                            {role.name === 'super-admin'
                                                ? t('All')
                                                : role.permissions_count}
                                        </td>
                                        <td className="tabular px-4 py-3">
                                            {role.users_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-1">
                                                {role.can.update && (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={roles.edit(
                                                                role.id,
                                                            )}
                                                            aria-label={t(
                                                                'Edit :name',
                                                                {
                                                                    name: role.name,
                                                                },
                                                            )}
                                                        >
                                                            <Pencil />
                                                        </Link>
                                                    </Button>
                                                )}
                                                {role.can.delete && (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={t(
                                                            'Delete :name',
                                                            {
                                                                name: role.name,
                                                            },
                                                        )}
                                                        onClick={() =>
                                                            setDeleting(role)
                                                        }
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <ConfirmDelete
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('Delete the :name role?', {
                    name: deleting ? t(roleLabel(deleting.name)) : '',
                })}
                description={
                    deleting && deleting.users_count > 0
                        ? t(
                              deleting.users_count === 1
                                  ? ':count person loses the permissions this role gave them.'
                                  : ':count people lose the permissions this role gave them.',
                              { count: deleting.users_count },
                          )
                        : t('Nobody has this role, so no one loses access.')
                }
                action={deleting ? roles.destroy(deleting.id) : null}
                confirmLabel={t('Delete role')}
            />
        </>
    );
}

RolesIndex.layout = {
    breadcrumbs: [{ title: 'Roles & permissions', href: roles.index() }],
};
