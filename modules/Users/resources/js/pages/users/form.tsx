import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import UserController from '@/actions/Modules/Users/Http/Controllers/UserController';
import PageHeader from '@/components/admin/page-header';
import { roleLabel } from '@/components/admin/role-badge';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import users from '@/routes/admin/users';

type EditableUser = {
    id: number;
    name: string;
    email: string;
    verified: boolean;
    roles: string[];
    created_at: string | null;
};

type Props = {
    user: EditableUser | null;
    roles: string[];
    isSelf?: boolean;
};

const roleHints: Record<string, string> = {
    'super-admin': 'Full access, including roles and other admins.',
    admin: 'Manages users. Sees roles but can’t change them.',
    user: 'Signs in and uses the app. No admin pages.',
};

export default function UserForm({ user, roles, isSelf = false }: Props) {
    const editing = user !== null;
    const { t } = useTranslation();
    const action = editing
        ? UserController.update.form(user.id)
        : UserController.store.form();

    return (
        <>
            <Head
                title={
                    editing
                        ? t('Edit :name', { name: user.name })
                        : t('Add user')
                }
            />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-8">
                <Link
                    href={users.index()}
                    className="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    {t('All users')}
                </Link>

                <PageHeader
                    title={editing ? user.name : t('Add user')}
                    description={
                        editing
                            ? user.email
                            : t(
                                  'Create an account and pick what this person can do. They sign in with the email and password you set here.',
                              )
                    }
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    resetOnSuccess={['password', 'password_confirmation']}
                    className="overflow-hidden rounded-xl border bg-card shadow-xs"
                >
                    {({ processing, errors }) => (
                        <>
                            <Section
                                title={t('Profile')}
                                description={t(
                                    'The name shows in the admin. The email is how they sign in.',
                                )}
                            >
                                <Field
                                    label={t('Name')}
                                    htmlFor="name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={user?.name}
                                        required
                                        autoComplete="off"
                                        aria-invalid={!!errors.name}
                                    />
                                </Field>
                                <Field
                                    label={t('Email address')}
                                    htmlFor="email"
                                    error={errors.email}
                                >
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        defaultValue={user?.email}
                                        required
                                        autoComplete="off"
                                        aria-invalid={!!errors.email}
                                    />
                                </Field>
                                <label className="flex items-start gap-3 text-sm">
                                    <Checkbox
                                        name="verified"
                                        value="1"
                                        defaultChecked={user?.verified ?? true}
                                        className="mt-0.5"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            {t('Mark email as verified')}
                                        </span>
                                        <span className="block text-muted-foreground">
                                            {t(
                                                'Leave it off to make them confirm the address before they can use the admin.',
                                            )}
                                        </span>
                                    </span>
                                </label>
                            </Section>

                            <Section
                                title={t('Password')}
                                description={
                                    editing
                                        ? t(
                                              'Leave both fields empty to keep the current password.',
                                          )
                                        : t(
                                              'Share it with them in a safe way. They can change it under Settings.',
                                          )
                                }
                            >
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        label={t('Password')}
                                        htmlFor="password"
                                        error={errors.password}
                                    >
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            required={!editing}
                                            autoComplete="new-password"
                                            aria-invalid={!!errors.password}
                                        />
                                    </Field>
                                    <Field
                                        label={t('Confirm password')}
                                        htmlFor="password_confirmation"
                                        error={errors.password_confirmation}
                                    >
                                        <PasswordInput
                                            id="password_confirmation"
                                            name="password_confirmation"
                                            required={!editing}
                                            autoComplete="new-password"
                                        />
                                    </Field>
                                </div>
                            </Section>

                            <Section
                                title={t('Roles')}
                                description={
                                    isSelf
                                        ? t(
                                              'You can’t change your own roles, so you can’t lock yourself out. Ask another admin.',
                                          )
                                        : t(
                                              'A person can hold more than one role. Their permissions add up.',
                                          )
                                }
                            >
                                <fieldset
                                    disabled={isSelf}
                                    className="grid gap-2 disabled:opacity-60"
                                >
                                    <legend className="sr-only">
                                        {t('Roles')}
                                    </legend>
                                    {roles.map((role) => (
                                        <label
                                            key={role}
                                            className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors duration-150 hover:bg-muted/40 has-[[data-state=checked]]:border-brand has-[[data-state=checked]]:bg-brand-soft/40"
                                        >
                                            <Checkbox
                                                name="roles[]"
                                                value={role}
                                                defaultChecked={
                                                    user
                                                        ? user.roles.includes(
                                                              role,
                                                          )
                                                        : role === 'user'
                                                }
                                                className="mt-0.5"
                                            />
                                            <span className="text-sm">
                                                <span className="font-medium">
                                                    {t(roleLabel(role))}
                                                </span>
                                                {roleHints[role] && (
                                                    <span className="block text-muted-foreground">
                                                        {t(roleHints[role])}
                                                    </span>
                                                )}
                                            </span>
                                        </label>
                                    ))}
                                </fieldset>
                                <InputError
                                    message={errors.roles ?? errors['roles.0']}
                                />
                            </Section>

                            <div className="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:justify-end md:px-6">
                                <Button variant="outline" asChild>
                                    <Link href={users.index()}>
                                        {t('Cancel')}
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing
                                        ? t('Save changes')
                                        : t('Create user')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children: React.ReactNode;
}) {
    return (
        <section className="grid gap-5 border-b px-5 py-6 last-of-type:border-b-0 md:grid-cols-[13rem_1fr] md:gap-8 md:px-6">
            <div className="space-y-1">
                <h2 className="font-medium">{title}</h2>
                <p className="text-sm leading-relaxed text-muted-foreground">
                    {description}
                </p>
            </div>
            <div className="grid content-start gap-5">{children}</div>
        </section>
    );
}

function Field({
    label,
    htmlFor,
    error,
    children,
}: {
    label: string;
    htmlFor: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

UserForm.layout = {
    breadcrumbs: [{ title: 'Users', href: users.index() }],
};
