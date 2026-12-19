import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import TeamController from '@/actions/Modules/Salons/Http/Controllers/TeamController';
import PageHeader from '@/components/admin/page-header';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import team from '@/routes/admin/team';
import { salonRoleHint, salonRoleLabel } from '../../lib/salon-roles';

type EditableMember = {
    id: number;
    name: string;
    email: string;
    role: string | null;
};

type Props = {
    member: EditableMember | null;
    salon: { id: number; name: string } | null;
    roles: string[];
    isSelf?: boolean;
};

export default function TeamMemberForm({
    member,
    salon,
    roles,
    isSelf = false,
}: Props) {
    const { t } = useTranslation();
    const editing = member !== null;
    const action = editing
        ? TeamController.update.form(member.id)
        : TeamController.store.form();
    const currentRole = member?.role ?? 'technician';

    return (
        <>
            <Head
                title={
                    editing
                        ? t('Edit :name', { name: member.name })
                        : t('Add person')
                }
            />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-8">
                <Link
                    href={team.index()}
                    className="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    {t('Whole team')}
                </Link>

                <PageHeader
                    title={editing ? member.name : t('Add person')}
                    description={
                        editing
                            ? member.email
                            : t(
                                  'Create an account in :salon. They sign in with the email and password you set here.',
                                  { salon: salon?.name ?? t('your salon') },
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
                                    'The email is how they sign in.',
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
                                        defaultValue={member?.name}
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
                                        defaultValue={member?.email}
                                        required
                                        autoComplete="off"
                                        aria-invalid={!!errors.email}
                                    />
                                </Field>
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
                                title={t('Role')}
                                description={
                                    isSelf
                                        ? t(
                                              'You can’t change your own role, so you can’t lock yourself out.',
                                          )
                                        : t(
                                              'What this person can see and change in the salon.',
                                          )
                                }
                            >
                                {isSelf && (
                                    <input
                                        type="hidden"
                                        name="role"
                                        value={currentRole}
                                    />
                                )}
                                <fieldset
                                    disabled={isSelf}
                                    className="grid gap-2 disabled:opacity-60"
                                >
                                    <legend className="sr-only">
                                        {t('Role')}
                                    </legend>
                                    {roles.map((role) => (
                                        <label
                                            key={role}
                                            className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors duration-150 hover:bg-muted/40 has-[:checked]:border-brand has-[:checked]:bg-brand-soft/40"
                                        >
                                            <input
                                                type="radio"
                                                name="role"
                                                value={role}
                                                defaultChecked={
                                                    role === currentRole
                                                }
                                                className="mt-1 size-4 accent-brand"
                                            />
                                            <span className="text-sm">
                                                <span className="font-medium">
                                                    {t(salonRoleLabel(role))}
                                                </span>
                                                {salonRoleHint(role) && (
                                                    <span className="block text-muted-foreground">
                                                        {t(
                                                            salonRoleHint(
                                                                role,
                                                            ) ?? '',
                                                        )}
                                                    </span>
                                                )}
                                            </span>
                                        </label>
                                    ))}
                                </fieldset>
                                <InputError message={errors.role} />
                            </Section>

                            <div className="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:justify-end md:px-6">
                                <Button variant="outline" asChild>
                                    <Link href={team.index()}>
                                        {t('Cancel')}
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing
                                        ? t('Save changes')
                                        : t('Add person')}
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

TeamMemberForm.layout = {
    breadcrumbs: [{ title: 'Team', href: team.index() }],
};
