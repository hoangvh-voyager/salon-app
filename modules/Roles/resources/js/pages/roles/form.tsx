import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import RoleController from '@/actions/Modules/Roles/Http/Controllers/RoleController';
import PageHeader from '@/components/admin/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import roles from '@/routes/admin/roles';

type EditableRole = {
    id: number;
    name: string;
    is_system: boolean;
    permissions: string[];
};

type Props = {
    role: EditableRole | null;
    permissionGroups: Record<string, string[]>;
};

const actionLabel: Record<string, string> = {
    view: 'View',
    create: 'Create',
    update: 'Edit',
    delete: 'Delete',
};

const groupLabel = (group: string) => group[0].toUpperCase() + group.slice(1);

export default function RoleForm({ role, permissionGroups }: Props) {
    const editing = role !== null;
    const { t } = useTranslation();
    const action = editing
        ? RoleController.update.form(role.id)
        : RoleController.store.form();

    return (
        <>
            <Head
                title={
                    editing
                        ? t('Edit :name', { name: role.name })
                        : t('Add role')
                }
            />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-8">
                <Link
                    href={roles.index()}
                    className="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    {t('All roles')}
                </Link>

                <PageHeader
                    title={
                        editing
                            ? t('Edit :name', { name: role.name })
                            : t('Add role')
                    }
                    description={t('Tick what people with this role may do.')}
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    className="overflow-hidden rounded-xl border bg-card shadow-xs"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2 border-b px-5 py-6 md:px-6">
                                <Label htmlFor="name">{t('Role name')}</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={role?.name}
                                    readOnly={role?.is_system}
                                    required
                                    placeholder="content-editor"
                                    className="max-w-sm"
                                    aria-invalid={!!errors.name}
                                    aria-describedby="name-hint"
                                />
                                <p
                                    id="name-hint"
                                    className="text-[13px] text-muted-foreground"
                                >
                                    {role?.is_system
                                        ? t(
                                              'System roles keep their name, because the code refers to it.',
                                          )
                                        : t(
                                              'Lowercase letters, numbers and dashes.',
                                          )}
                                </p>
                                <InputError message={errors.name} />
                            </div>

                            <div className="divide-y">
                                {Object.entries(permissionGroups).map(
                                    ([group, permissions]) => (
                                        <fieldset
                                            key={group}
                                            className="grid gap-3 px-5 py-5 md:grid-cols-[13rem_1fr] md:px-6"
                                        >
                                            <legend className="float-left font-medium md:pt-2">
                                                {t(groupLabel(group))}
                                            </legend>
                                            <div className="flex flex-wrap gap-2">
                                                {permissions.map(
                                                    (permission) => (
                                                        <label
                                                            key={permission}
                                                            className="flex h-10 cursor-pointer items-center gap-2.5 rounded-lg border px-3 text-sm transition-colors duration-150 hover:bg-muted/40 has-[[data-state=checked]]:border-brand has-[[data-state=checked]]:bg-brand-soft/40"
                                                        >
                                                            <Checkbox
                                                                name="permissions[]"
                                                                value={
                                                                    permission
                                                                }
                                                                defaultChecked={role?.permissions.includes(
                                                                    permission,
                                                                )}
                                                            />
                                                            {t(
                                                                actionLabel[
                                                                    permission.split(
                                                                        '.',
                                                                    )[1]
                                                                ] ?? permission,
                                                            )}
                                                        </label>
                                                    ),
                                                )}
                                            </div>
                                        </fieldset>
                                    ),
                                )}
                            </div>
                            <InputError
                                className="px-6 pb-4"
                                message={errors.permissions}
                            />

                            <div className="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:justify-end md:px-6">
                                <Button variant="outline" asChild>
                                    <Link href={roles.index()}>
                                        {t('Cancel')}
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing
                                        ? t('Save changes')
                                        : t('Create role')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

RoleForm.layout = {
    breadcrumbs: [{ title: 'Roles & permissions', href: roles.index() }],
};
