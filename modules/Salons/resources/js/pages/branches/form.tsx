import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import BranchController from '@/actions/Modules/Salons/Http/Controllers/BranchController';
import PageHeader from '@/components/admin/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import branches from '@/routes/admin/branches';

type EditableBranch = {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
    is_active: boolean;
};

type Props = {
    branch: EditableBranch | null;
    salon: { id: number; name: string } | null;
};

export default function BranchForm({ branch, salon }: Props) {
    const { t } = useTranslation();
    const editing = branch !== null;
    const action = editing
        ? BranchController.update.form(branch.id)
        : BranchController.store.form();

    return (
        <>
            <Head
                title={
                    editing
                        ? t('Edit :name', { name: branch.name })
                        : t('Add branch')
                }
            />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-8">
                <Link
                    href={branches.index()}
                    className="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    {t('All branches')}
                </Link>

                <PageHeader
                    title={editing ? branch.name : t('Add branch')}
                    description={salon ? salon.name : undefined}
                />

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    className="overflow-hidden rounded-xl border bg-card shadow-xs"
                >
                    {({ processing, errors }) => (
                        <>
                            <section className="grid gap-5 px-5 py-6 md:px-6">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">{t('Name')}</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={branch?.name}
                                        required
                                        autoComplete="off"
                                        aria-invalid={!!errors.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">
                                            {t('Phone')}
                                        </Label>
                                        <Input
                                            id="phone"
                                            name="phone"
                                            type="tel"
                                            defaultValue={branch?.phone ?? ''}
                                            aria-invalid={!!errors.phone}
                                        />
                                        <InputError message={errors.phone} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="address">
                                            {t('Address')}
                                        </Label>
                                        <Input
                                            id="address"
                                            name="address"
                                            defaultValue={branch?.address ?? ''}
                                            aria-invalid={!!errors.address}
                                        />
                                        <InputError message={errors.address} />
                                    </div>
                                </div>
                                <label className="flex items-start gap-3 text-sm">
                                    <Checkbox
                                        name="is_active"
                                        value="1"
                                        defaultChecked={
                                            branch?.is_active ?? true
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>
                                        <span className="font-medium">
                                            {t('Branch is open')}
                                        </span>
                                        <span className="block text-muted-foreground">
                                            {t(
                                                'Closed branches take no bookings.',
                                            )}
                                        </span>
                                    </span>
                                </label>
                            </section>

                            <div className="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:justify-end md:px-6">
                                <Button variant="outline" asChild>
                                    <Link href={branches.index()}>
                                        {t('Cancel')}
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing
                                        ? t('Save changes')
                                        : t('Create branch')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

BranchForm.layout = {
    breadcrumbs: [{ title: 'Branches', href: branches.index() }],
};
