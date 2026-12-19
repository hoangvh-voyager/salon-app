import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import StaffMemberController from '@/actions/Modules/Staff/Http/Controllers/StaffMemberController';
import PageHeader from '@/components/admin/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import staffRoutes from '@/routes/admin/staff';
import { positionLabel } from '../../lib/positions';

type EditableMember = {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    position: string;
    branch_id: number | null;
    hired_on: string | null;
    is_active: boolean;
    services: number[];
};

type ServiceOption = { id: number; name: string; category: string | null };

type Props = {
    member: EditableMember | null;
    positions: string[];
    branches: { id: number; name: string }[];
    services: ServiceOption[];
};

// Kept as a plain string so the native select looks like the other inputs.
const selectClass =
    'h-10 w-full rounded-md border border-input bg-card px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm';

export default function StaffForm({
    member,
    positions,
    branches,
    services,
}: Props) {
    const { t } = useTranslation();
    const editing = member !== null;
    const action = editing
        ? StaffMemberController.update.form(member.id)
        : StaffMemberController.store.form();

    return (
        <>
            <Head
                title={
                    editing
                        ? t('Edit :name', { name: member.name })
                        : t('Add staff member')
                }
            />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-8">
                <Link
                    href={staffRoutes.index()}
                    className="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    {t('All staff')}
                </Link>

                <PageHeader
                    title={editing ? member.name : t('Add staff member')}
                    description={t(
                        "A staff profile doesn't need a sign-in. Pick the services this person can do, so bookings only go to the right people.",
                    )}
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    className="overflow-hidden rounded-xl border bg-card shadow-xs"
                >
                    {({ processing, errors }) => (
                        <>
                            <Section
                                title={t('Profile')}
                                description={t(
                                    'How the salon reaches this person.',
                                )}
                            >
                                <Field
                                    label={t('Full name')}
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
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        label={t('Phone')}
                                        htmlFor="phone"
                                        error={errors.phone}
                                    >
                                        <Input
                                            id="phone"
                                            name="phone"
                                            type="tel"
                                            defaultValue={member?.phone ?? ''}
                                            aria-invalid={!!errors.phone}
                                        />
                                    </Field>
                                    <Field
                                        label={t('Email')}
                                        htmlFor="email"
                                        error={errors.email}
                                    >
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            defaultValue={member?.email ?? ''}
                                            aria-invalid={!!errors.email}
                                        />
                                    </Field>
                                </div>
                            </Section>

                            <Section
                                title={t('Work')}
                                description={t(
                                    'Their job, where they work and since when.',
                                )}
                            >
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        label={t('Job')}
                                        htmlFor="position"
                                        error={errors.position}
                                    >
                                        <select
                                            id="position"
                                            name="position"
                                            defaultValue={
                                                member?.position ?? 'technician'
                                            }
                                            className={selectClass}
                                            aria-invalid={!!errors.position}
                                        >
                                            {positions.map((position) => (
                                                <option
                                                    key={position}
                                                    value={position}
                                                >
                                                    {positionLabel(position)}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                    <Field
                                        label={t('Branch')}
                                        htmlFor="branch_id"
                                        error={errors.branch_id}
                                    >
                                        <select
                                            id="branch_id"
                                            name="branch_id"
                                            defaultValue={
                                                member?.branch_id ??
                                                (branches.length === 1
                                                    ? branches[0].id
                                                    : '')
                                            }
                                            className={selectClass}
                                            aria-invalid={!!errors.branch_id}
                                        >
                                            <option value="">
                                                {t('Any branch')}
                                            </option>
                                            {branches.map((branch) => (
                                                <option
                                                    key={branch.id}
                                                    value={branch.id}
                                                >
                                                    {branch.name}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                </div>
                                <Field
                                    label={t('Started on')}
                                    htmlFor="hired_on"
                                    error={errors.hired_on}
                                >
                                    <Input
                                        id="hired_on"
                                        name="hired_on"
                                        type="date"
                                        defaultValue={member?.hired_on ?? ''}
                                        className="sm:max-w-56"
                                        aria-invalid={!!errors.hired_on}
                                    />
                                </Field>
                                <label className="flex items-start gap-3 text-sm">
                                    <Checkbox
                                        name="is_active"
                                        value="1"
                                        defaultChecked={
                                            member?.is_active ?? true
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            {t('Works here now')}
                                        </span>
                                        <span className="block text-muted-foreground">
                                            {t(
                                                'Turn it off when someone leaves, to keep their history.',
                                            )}
                                        </span>
                                    </span>
                                </label>
                            </Section>

                            <Section
                                title={t('Services')}
                                description={t(
                                    'What this person can do. Only services on sale are listed.',
                                )}
                            >
                                {services.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        {t(
                                            'The salon has no services on sale yet. Add them on the Services page first.',
                                        )}
                                    </p>
                                ) : (
                                    <fieldset className="grid gap-2 sm:grid-cols-2">
                                        <legend className="sr-only">
                                            {t('Services')}
                                        </legend>
                                        {services.map((service) => (
                                            <label
                                                key={service.id}
                                                className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors duration-150 hover:bg-muted/40 has-[[data-state=checked]]:border-brand has-[[data-state=checked]]:bg-brand-soft/40"
                                            >
                                                <Checkbox
                                                    name="services[]"
                                                    value={String(service.id)}
                                                    defaultChecked={
                                                        member?.services.includes(
                                                            service.id,
                                                        ) ?? false
                                                    }
                                                    className="mt-0.5"
                                                />
                                                <span className="text-sm">
                                                    <span className="font-medium">
                                                        {service.name}
                                                    </span>
                                                    {service.category && (
                                                        <span className="block text-muted-foreground">
                                                            {service.category}
                                                        </span>
                                                    )}
                                                </span>
                                            </label>
                                        ))}
                                    </fieldset>
                                )}
                                <InputError
                                    message={
                                        errors.services ?? errors['services.0']
                                    }
                                />
                            </Section>

                            <div className="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:justify-end md:px-6">
                                <Button variant="outline" asChild>
                                    <Link href={staffRoutes.index()}>
                                        {t('Cancel')}
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing
                                        ? t('Save changes')
                                        : t('Add staff member')}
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

StaffForm.layout = {
    breadcrumbs: [{ title: 'Staff', href: staffRoutes.index() }],
};
