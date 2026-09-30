import { KeyRound, ShieldCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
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
import type { Permission, Role } from './types';

interface ShowRoleDialogProps {
    role: Role;
    children: ReactNode;
}

export default function ShowRoleDialog({
    role,
    children,
}: ShowRoleDialogProps) {
    const [open, setOpen] = useState(false);
    const isDesktop = useMediaQuery('(min-width: 768px)');

    const permissionGroups = useMemo(() => {
        return role.permissions.reduce<Record<string, Permission[]>>(
            (groups, permission) => {
                const [resource = 'General'] = permission.name.split(':');

                groups[resource] = groups[resource] ?? [];
                groups[resource].push(permission);

                return groups;
            },
            {},
        );
    }, [role.permissions]);

    const details = (
        <div className="space-y-5">
            <div className="mt-5 rounded-lg border bg-muted/30 p-4">
                <div className="mb-3 flex items-start gap-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
                        <ShieldCheck className="size-4" />
                    </span>
                    <div className="min-w-0">
                        <div className="flex items-center gap-2">
                            <Label className="text-sm font-semibold">
                                {role.name}
                            </Label>
                            <Badge variant="outline" className="text-xs">
                                {role.guard_name}
                            </Badge>
                        </div>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Identifier shown wherever this role is listed.
                        </p>
                    </div>
                </div>
            </div>

            <div className="overflow-hidden rounded-lg border">
                <div className="border-b bg-muted/40 p-4">
                    <div className="flex items-start gap-3">
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-background text-muted-foreground shadow-xs">
                            <KeyRound className="size-4" />
                        </span>
                        <div>
                            <Label className="text-sm font-semibold">
                                Permissions
                            </Label>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {role.permissions.length} assigned
                            </p>
                        </div>
                    </div>
                </div>

                <div className="max-h-72 overflow-y-auto p-2">
                    {role.permissions.length === 0 ? (
                        <div className="flex min-h-28 flex-col items-center justify-center rounded-md border border-dashed p-6 text-center">
                            <KeyRound className="mb-2 size-5 text-muted-foreground" />
                            <p className="text-sm font-medium">
                                No permissions assigned
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                This role does not grant any permissions yet.
                            </p>
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {Object.entries(permissionGroups).map(
                                ([resource, permissions]) => (
                                    <div key={resource}>
                                        <div className="mb-1 flex items-center justify-between px-2">
                                            <span className="text-xs font-medium text-muted-foreground uppercase">
                                                {resource}
                                            </span>
                                            <Badge variant="secondary">
                                                {permissions.length}
                                            </Badge>
                                        </div>
                                        <div className="grid gap-1">
                                            {permissions.map((permission) => (
                                                <div
                                                    key={permission.id}
                                                    className="flex items-center gap-3 rounded-md border border-transparent bg-muted/30 px-3 py-2 text-sm"
                                                >
                                                    <span className="min-w-0 flex-1 truncate font-normal">
                                                        {permission.name}
                                                    </span>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                ),
                            )}
                        </div>
                    )}
                </div>
            </div>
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
                <DialogContent className="flex max-h-[calc(100vh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl">
                    <DialogHeader className="shrink-0 border-b bg-muted/30 p-6 pb-4">
                        <DialogTitle>View role</DialogTitle>
                        <DialogDescription>
                            Read-only details and permissions for this role.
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
                    <DrawerTitle>View role</DrawerTitle>
                    <DrawerDescription>
                        Read-only details and permissions for this role.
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
