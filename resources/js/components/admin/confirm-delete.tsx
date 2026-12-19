import { router } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';
import type { RouteDefinition } from '@/wayfinder';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

export default function ConfirmDelete({
    open,
    onOpenChange,
    title,
    description,
    action,
    confirmLabel,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: React.ReactNode;
    action: RouteDefinition<'delete'> | null;
    confirmLabel: string;
}) {
    const [processing, setProcessing] = useState(false);
    const { t } = useTranslation();

    const confirm = () => {
        if (!action) {
            return;
        }

        router.visit(action, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                onOpenChange(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription className="text-[15px] leading-relaxed">
                    {description}
                </DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="outline">{t('Keep it')}</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        onClick={confirm}
                        disabled={processing}
                    >
                        {processing && <Spinner />}
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
