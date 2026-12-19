import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import SalonController from '@/actions/Modules/Salons/Http/Controllers/SalonController';
import PageHeader from '@/components/admin/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import salons from '@/routes/admin/salons';

type EditableSalon = {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
    is_active: boolean;
    members: number[];
};

type Person = { id: number; name: string; email: string };

type Props = {
    salon: EditableSalon | null;
    people: Person[];
};

export default function SalonForm({ salon, people }: Props) {
    const editing = salon !== null;
    const { t } = useTranslation();
    const action = editing
        ? SalonController.update.form(salon.id)
        : SalonController.store.form();

    return (
        <>
            <Head
                title={
                    editing
                        ? t('Edit :name', { name: salon.name })
                        : t('Add salon')
                }
            />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-8">
                <Link
                    href={salons.index()}
                    className="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    {t('All salons')}
                </Link>

                <PageHeader
                    title={editing ? salon.name : t('Add salon')}
                    description={
                        editing
                            ? t('Change the shop details and who works here.')
                            : t(
                                  'A new salon gets its first branch straight away, so the owner can add services and staff right after.',
                              )
                    }
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    className="overflow-hidden rounded-xl border bg-card shadow-xs"
                >
                    {({ processing, errors }) => (
                        <>
                            <Section
                                title={t('Shop')}
                                description={t(
                                    'Customers see the name and phone number when they book.',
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
                                        defaultValue={salon?.name}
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
                                            defaultValue={salon?.phone ?? ''}
                                            aria-invalid={!!errors.phone}
                                        />
                                    </Field>
                                    <Field
                                        label={t('Address')}
                                        htmlFor="address"
                                        error={errors.address}
                                    >
                                        <Input
                                            id="address"
                                            name="address"
                                            defaultValue={salon?.address ?? ''}
                                            aria-invalid={!!errors.address}
                                        />
                                    </Field>
                                </div>
                                <label className="flex items-start gap-3 text-sm">
                                    <Checkbox
                                        name="is_active"
                                        value="1"
                                        defaultChecked={
                                            salon?.is_active ?? true
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            {t('Salon is active')}
                                        </span>
                                        <span className="block text-muted-foreground">
                                            {t(
                                                'Switch it off to pause the shop without losing its data.',
                                            )}
                                        </span>
                                    </span>
                                </label>
                            </Section>

                            <Section
                                title={t('People')}
                                description={t(
                                    'Accounts that work in this salon. Each account can belong to one salon only.',
                                )}
                            >
                                {people.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        {t(
                                            'Everyone already works in a salon. Add an account on the Users page first.',
                                        )}
                                    </p>
                                ) : (
                                    <fieldset className="grid gap-2">
                                        <legend className="sr-only">
                                            {t('People')}
                                        </legend>
                                        {people.map((person) => (
                                            <label
                                                key={person.id}
                                                className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors duration-150 hover:bg-muted/40 has-[[data-state=checked]]:border-brand has-[[data-state=checked]]:bg-brand-soft/40"
                                            >
                                                <Checkbox
                                                    name="members[]"
                                                    value={String(person.id)}
                                                    defaultChecked={
                                                        salon?.members.includes(
                                                            person.id,
                                                        ) ?? false
                                                    }
                                                    className="mt-0.5"
                                                />
                                                <span className="text-sm">
                                                    <span className="font-medium">
                                                        {person.name}
                                                    </span>
                                                    <span className="block text-muted-foreground">
                                                        {person.email}
                                                    </span>
                                                </span>
                                            </label>
                                        ))}
                                    </fieldset>
                                )}
                                <InputError
                                    message={
                                        errors.members ?? errors['members.0']
                                    }
                                />
                            </Section>

                            <div className="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:justify-end md:px-6">
                                <Button variant="outline" asChild>
                                    <Link href={salons.index()}>
                                        {t('Cancel')}
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing
                                        ? t('Save changes')
                                        : t('Create salon')}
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

SalonForm.layout = {
    breadcrumbs: [{ title: 'Salons', href: salons.index() }],
};
