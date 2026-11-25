import { Mail, Phone, ShieldCheck, User as UserIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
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
import { Label } from '@/components/ui/label';
import { useMediaQuery } from '@/hooks/use-media-query';
import type { StatusOption, User } from './types';
import UserStatusBadge from './user-status-badge';
import UserStatusHistory from './user-status-history';

interface ShowUserDialogProps {
    user: User;
    statuses: StatusOption[];
    children: ReactNode;
}

export default function ShowUserDialog({
    user,
    statuses,
    children,
}: ShowUserDialogProps) {
    const [open, setOpen] = useState(false);
    const isDesktop = useMediaQuery('(min-width: 768px)');

    const details = (
        <div className="space-y-5">
            <div className="mt-5 border bg-muted/30 p-4">
                <div className="flex items-start gap-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
                        <UserIcon className="size-4" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <Label className="text-sm font-semibold">
                            {user.name}
                        </Label>
                        <p className="mt-0.5 flex items-center gap-1.5 text-xs text-muted-foreground">
                            <Phone className="size-3 shrink-0" />
                            {user.phone}
                        </p>
                        {user.email && (
                            <p className="mt-0.5 flex items-center gap-1.5 text-xs text-muted-foreground">
                                <Mail className="size-3 shrink-0" />
                                {user.email}
                            </p>
                        )}
                    </div>
                    {user.phone_verified_at ? (
                        <Badge variant="secondary" className="shrink-0 text-xs">
                            Verified
                        </Badge>
                    ) : (
                        <Badge variant="outline" className="shrink-0 text-xs">
                            Unverified
                        </Badge>
                    )}
                </div>
            </div>

            <div className="overflow-hidden border">
                <div className="border-b bg-muted/40 p-4">
                    <div className="flex items-start gap-3">
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-background text-muted-foreground shadow-xs">
                            <ShieldCheck className="size-4" />
                        </span>
                        <div>
                            <Label className="text-sm font-semibold">
                                Roles
                            </Label>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {user.roles.length} assigned
                            </p>
                        </div>
                    </div>
                </div>

                <div className="p-4">
                    {user.roles.length === 0 ? (
                        <div className="flex min-h-20 flex-col items-center justify-center rounded-md border border-dashed p-6 text-center">
                            <ShieldCheck className="mb-2 size-5 text-muted-foreground" />
                            <p className="text-sm font-medium">
                                No roles assigned
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                This user has no roles yet.
                            </p>
                        </div>
                    ) : (
                        <div className="flex flex-wrap gap-2">
                            {user.roles.map((role) => (
                                <Badge key={role.id} variant="secondary">
                                    {role.name}
                                </Badge>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            <p className="text-xs text-muted-foreground">
                Member since{' '}
                {new Date(user.created_at).toLocaleDateString(undefined, {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                })}
            </p>

            <div className="flex items-center justify-between border-t pt-4">
                <Label className="text-sm font-semibold">Status</Label>
                <UserStatusBadge status={user.status} statuses={statuses} />
            </div>

            <UserStatusHistory user={user} statuses={statuses} />
        </div>
    );

    const footer = (
        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
            Close
        </Button>
    );

    if (isDesktop) {
        return (
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogTrigger asChild>{children}</DialogTrigger>
                <DialogContent className="flex max-h-[calc(100vh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg">
                    <DialogHeader className="shrink-0 border-b bg-muted/30 p-6 pb-4">
                        <DialogTitle>View user</DialogTitle>
                        <DialogDescription>
                            Read-only details and roles for this user.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="flex-1 overflow-y-auto px-6 py-4">
                        {details}
                    </div>
                    <DialogFooter className="shrink-0 gap-2 border-t bg-muted/30 px-6 py-4">
                        {footer}
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        );
    }

    return (
        <Drawer open={open} onOpenChange={setOpen}>
            <DrawerTrigger asChild>{children}</DrawerTrigger>
            <DrawerContent className="overflow-hidden">
                <DrawerHeader className="shrink-0 text-left">
                    <DrawerTitle>View user</DrawerTitle>
                    <DrawerDescription>
                        Read-only details and roles for this user.
                    </DrawerDescription>
                </DrawerHeader>
                <div className="flex-1 overflow-y-auto px-4 py-4">
                    {details}
                </div>
                <DrawerFooter className="shrink-0 gap-2 border-t bg-muted/30 px-4 py-4">
                    {footer}
                </DrawerFooter>
            </DrawerContent>
        </Drawer>
    );
}
