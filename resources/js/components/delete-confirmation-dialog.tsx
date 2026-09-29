import { AlertTriangle } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Drawer,
    DrawerContent,
    DrawerDescription,
    DrawerFooter,
    DrawerHeader,
    DrawerTitle,
    DrawerTrigger,
} from '@/components/ui/drawer';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useMediaQuery } from '@/hooks/use-media-query';

interface DeleteConfirmationDialogProps {
    trigger?: ReactNode;
    title: string;
    description: string;
    children?: (disabled: boolean, onClose: () => void) => ReactNode;
    requiredText?: string;
}

export default function DeleteConfirmationDialog({
    trigger,
    title,
    description,
    children,
    requiredText,
}: DeleteConfirmationDialogProps) {
    const [confirmText, setConfirmText] = useState('');
    const [open, setOpen] = useState(false);
    const isDesktop = useMediaQuery('(min-width: 768px)');

    const disabled = requiredText ? confirmText !== requiredText : false;

    const handleOpenChange = (newOpen: boolean) => {
        setOpen(newOpen);

        if (!newOpen) {
            setConfirmText('');
        }
    };

    const footer =
        typeof children === 'function' ? (
            children(disabled, () => setOpen(false))
        ) : (
            <>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setOpen(false)}
                >
                    Cancel
                </Button>
                <Button type="button" variant="destructive" disabled={disabled}>
                    Delete
                </Button>
            </>
        );

    const confirmationBody = requiredText && (
        <div className="mt-5 border bg-muted/30 p-4">
            <div className="mb-3 flex items-start gap-3">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-destructive/10 text-destructive">
                    <AlertTriangle className="size-4" />
                </span>
                <div className="min-w-0">
                    <Label htmlFor="confirm" className="text-sm font-semibold">
                        Confirm deletion
                    </Label>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        Type{' '}
                        <span className="font-mono font-semibold text-foreground">
                            {requiredText}
                        </span>{' '}
                        exactly to unlock the delete button.
                    </p>
                </div>
            </div>
            <Input
                id="confirm"
                autoComplete="off"
                value={confirmText}
                placeholder={requiredText}
                onChange={(event) => setConfirmText(event.target.value)}
            />
        </div>
    );

    if (isDesktop) {
        return (
            <Dialog open={open} onOpenChange={handleOpenChange}>
                <DialogTrigger asChild>{trigger}</DialogTrigger>
                <DialogContent className="flex max-h-[calc(100vh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg">
                    <DialogHeader className="shrink-0 border-b bg-muted/30 p-6 pb-4">
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    <div className="flex-1 overflow-y-auto px-6 py-4">
                        <div className="space-y-5">{confirmationBody}</div>
                    </div>
                    <DialogFooter className="shrink-0 gap-2 border-t bg-muted/30 px-6 py-4">
                        {footer}
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        );
    }

    return (
        <Drawer open={open} onOpenChange={handleOpenChange}>
            <DrawerTrigger asChild>{trigger}</DrawerTrigger>
            <DrawerContent className="overflow-hidden">
                <DrawerHeader className="shrink-0 text-left">
                    <DrawerTitle>{title}</DrawerTitle>
                    <DrawerDescription>{description}</DrawerDescription>
                </DrawerHeader>
                <div className="flex-1 overflow-y-auto px-4 py-4">
                    <div className="space-y-5">{confirmationBody}</div>
                </div>
                <DrawerFooter className="shrink-0 gap-2 border-t bg-muted/30 px-4 py-4">
                    {footer}
                </DrawerFooter>
            </DrawerContent>
        </Drawer>
    );
}
