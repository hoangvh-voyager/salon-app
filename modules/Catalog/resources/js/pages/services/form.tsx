import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import ServiceController from '@/actions/Modules/Catalog/Http/Controllers/ServiceController';
import PageHeader from '@/components/admin/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import services from '@/routes/admin/services';

type EditableService = {
    id: number;
    name: string;
    category: string | null;
    duration_minutes: number;
    price: number;
    description: string | null;
    is_active: boolean;
};

type Props = {
    service: EditableService | null;
    categories: string[];
};

// Kept as a plain string so the textarea looks like the other inputs.
const textareaClass =
    'min-h-24 w-full rounded-md border border-input bg-card px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm';

export default function ServiceForm({ service, categories }: Props) {
    const { t } = useTranslation();
    const editing = service !== null;
    const action = editing
        ? ServiceController.update.form(service.id)
        : ServiceController.store.form();

    return (
        <>
            <Head
                title={
                    editing
                        ? t('Edit :name', { name: service.name })
                        : t('Add service')
                }
            />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-8">
                <Link
                    href={services.index()}
                    className="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    {t('All services')}
                </Link>

                <PageHeader
                    title={editing ? service.name : t('Add service')}
                    description={t(
                        'Customers see the name, time and price when they book.',
                    )}
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    className="overflow-hidden rounded-xl border bg-card shadow-xs"
                >
                    {({ processing, errors }) => (
                        <>
                            <section className="grid gap-5 px-5 py-6 md:px-6">
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {t('Name')}
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={service?.name}
                                            required
                                            autoComplete="off"
                                            aria-invalid={!!errors.name}
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="category">
                                            {t('Category')}
                                        </Label>
                                        <Input
                                            id="category"
                                            name="category"
                                            list="service-categories"
                                            defaultValue={
                                                service?.category ?? ''
                                            }
                                            placeholder={t(
                                                'Hair, Nails, Massage…',
                                            )}
                                            aria-invalid={!!errors.category}
                                        />
                                        <datalist id="service-categories">
                                            {categories.map((category) => (
                                                <option
                                                    key={category}
                                                    value={category}
                                                />
                                            ))}
                                        </datalist>
                                        <InputError message={errors.category} />
                                    </div>
                                </div>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="duration_minutes">
                                            {t('Time (minutes)')}
                                        </Label>
                                        <Input
                                            id="duration_minutes"
                                            name="duration_minutes"
                                            type="number"
                                            min={5}
                                            max={720}
                                            step={5}
                                            defaultValue={
                                                service?.duration_minutes ?? 60
                                            }
                                            required
                                            aria-invalid={
                                                !!errors.duration_minutes
                                            }
                                        />
                                        <InputError
                                            message={errors.duration_minutes}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="price">
                                            {t('Price (VND)')}
                                        </Label>
                                        <Input
                                            id="price"
                                            name="price"
                                            type="number"
                                            min={0}
                                            step={1000}
                                            defaultValue={service?.price ?? ''}
                                            required
                                            aria-invalid={!!errors.price}
                                        />
                                        <InputError message={errors.price} />
                                    </div>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="description">
                                        {t('Description')}
                                    </Label>
                                    <textarea
                                        id="description"
                                        name="description"
                                        defaultValue={
                                            service?.description ?? ''
                                        }
                                        className={textareaClass}
                                        aria-invalid={!!errors.description}
                                    />
                                    <InputError message={errors.description} />
                                </div>
                                <label className="flex items-start gap-3 text-sm">
                                    <Checkbox
                                        name="is_active"
                                        value="1"
                                        defaultChecked={
                                            service?.is_active ?? true
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            {t('On sale')}
                                        </span>
                                        <span className="block text-muted-foreground">
                                            {t(
                                                "Hidden services stay in the list but customers can't book them.",
                                            )}
                                        </span>
                                    </span>
                                </label>
                            </section>

                            <div className="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:justify-end md:px-6">
                                <Button variant="outline" asChild>
                                    <Link href={services.index()}>
                                        {t('Cancel')}
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing
                                        ? t('Save changes')
                                        : t('Create service')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

ServiceForm.layout = {
    breadcrumbs: [{ title: 'Services', href: services.index() }],
};
