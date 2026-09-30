import { Form } from '@inertiajs/react';
import { KeyRound, Search, ShieldCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Spinner } from '@/components/ui/spinner';
import { useMediaQuery } from '@/hooks/use-media-query';
import { cn } from '@/lib/utils';
import type { Permission, Role } from './types';

interface EditRoleDialogProps {
    role: Role;
    availablePermissions: Permission[];
    children: ReactNode;
}

export default function EditRoleDialog({
    role,
    availablePermissions,
    children,
}: EditRoleDialogProps) {
    const [open, setOpen] = useState(false);
    const [permissionSearch, setPermissionSearch] = useState('');
    const [selectedPermissions, setSelectedPermissions] = useState<string[]>(
        () => role.permissions.map((permission) => permission.name),
    );
    const isDesktop = useMediaQuery('(min-width: 768px)');

    const filteredPermissionGroups = useMemo(() => {
        const query = permissionSearch.trim().toLowerCase();
        const filteredPermissions = query
            ? availablePermissions.filter((permission) =>
                  permission.name.toLowerCase().includes(query),
              )
            : availablePermissions;

        return filteredPermissions.reduce<Record<string, Permission[]>>(
            (groups, permission) => {
                const [resource = 'General'] = permission.name.split(':');

                groups[resource] = groups[resource] ?? [];
                groups[resource].push(permission);

                return groups;
            },
            {},
        );
    }, [availablePermissions, permissionSearch]);

    const visiblePermissionNames = Object.values(filteredPermissionGroups)
        .flat()
        .map((permission) => permission.name);
    const selectedPermissionCount = selectedPermissions.length;

    const updateOpen = (nextOpen: boolean) => {
        setOpen(nextOpen);

        if (nextOpen) {
            setSelectedPermissions(
                role.permissions.map((permission) => permission.name),
            );
            setPermissionSearch('');
        } else {
            setPermissionSearch('');
        }
    };

    const togglePermission = (permissionName: string, checked: boolean) => {
        setSelectedPermissions((currentPermissions) => {
            if (checked) {
                return currentPermissions.includes(permissionName)
                    ? currentPermissions
                    : [...currentPermissions, permissionName];
            }

            return currentPermissions.filter((name) => name !== permissionName);
        });
    };

    const selectVisiblePermissions = () => {
        setSelectedPermissions((currentPermissions) => [
            ...currentPermissions,
            ...visiblePermissionNames.filter(
                (name) => !currentPermissions.includes(name),
            ),
        ]);
    };

    const clearVisiblePermissions = () => {
        setSelectedPermissions((currentPermissions) =>
            currentPermissions.filter(
                (name) => !visiblePermissionNames.includes(name),
            ),
        );
    };

    const formFields = (errors: Record<string, string | undefined>) => (
        <div className="space-y-5">
            <div className="mt-5 rounded-lg border bg-muted/30 p-4">
                <div className="mb-3 flex items-start gap-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
                        <ShieldCheck className="size-4" />
                    </span>
                    <div className="min-w-0">
                        <Label
                            htmlFor="edit-name"
                            className="text-sm font-semibold"
                        >
                            Role name
                        </Label>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Use a short operational name that is easy to scan.
                        </p>
                    </div>
                </div>
                <Input
                    id="edit-name"
                    name="name"
                    type="text"
                    required
                    defaultValue={role.name}
                    placeholder="Campaign manager"
                    autoFocus
                />
                <InputError message={errors.name} className="mt-1" />
            </div>

            <div className="overflow-hidden rounded-lg border">
                <div className="border-b bg-muted/40 p-4">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div className="flex items-start gap-3">
                            <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-background text-muted-foreground shadow-xs">
                                <KeyRound className="size-4" />
                            </span>
                            <div>
                                <Label className="text-sm font-semibold">
                                    Permissions
                                </Label>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    {selectedPermissionCount} of{' '}
                                    {availablePermissions.length} selected
                                </p>
                            </div>
                        </div>

                        {availablePermissions.length > 0 && (
                            <div className="flex items-center gap-2">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    onClick={selectVisiblePermissions}
                                    disabled={
                                        visiblePermissionNames.length === 0
                                    }
                                >
                                    Select visible
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    onClick={clearVisiblePermissions}
                                    disabled={
                                        visiblePermissionNames.length === 0
                                    }
                                >
                                    Clear
                                </Button>
                            </div>
                        )}
                    </div>

                    <div className="relative mt-4">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            value={permissionSearch}
                            onChange={(event) =>
                                setPermissionSearch(event.target.value)
                            }
                            placeholder="Search permissions"
                            className="pl-9"
                        />
                    </div>
                </div>

                <div className="max-h-72 overflow-y-auto p-2">
                    {availablePermissions.length === 0 ? (
                        <div className="flex min-h-28 flex-col items-center justify-center rounded-md border border-dashed p-6 text-center">
                            <KeyRound className="mb-2 size-5 text-muted-foreground" />
                            <p className="text-sm font-medium">
                                No permissions available
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Add permissions before assigning scoped access.
                            </p>
                        </div>
                    ) : visiblePermissionNames.length === 0 ? (
                        <div className="flex min-h-28 flex-col items-center justify-center rounded-md border border-dashed p-6 text-center">
                            <Search className="mb-2 size-5 text-muted-foreground" />
                            <p className="text-sm font-medium">
                                No matching permissions
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Try a different permission name.
                            </p>
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {Object.entries(filteredPermissionGroups).map(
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
                                            {permissions.map((permission) => {
                                                const isSelected =
                                                    selectedPermissions.includes(
                                                        permission.name,
                                                    );

                                                return (
                                                    <div
                                                        key={permission.id}
                                                        className={cn(
                                                            'flex items-center gap-3 rounded-md border border-transparent px-3 py-2 text-sm transition-colors hover:bg-muted/70',
                                                            isSelected &&
                                                                'border-primary/20 bg-primary/5 text-foreground',
                                                        )}
                                                    >
                                                        <Checkbox
                                                            id={`edit-perm-${permission.id}`}
                                                            checked={isSelected}
                                                            onCheckedChange={(
                                                                checked,
                                                            ) =>
                                                                togglePermission(
                                                                    permission.name,
                                                                    checked ===
                                                                        true,
                                                                )
                                                            }
                                                        />
                                                        <Label
                                                            htmlFor={`edit-perm-${permission.id}`}
                                                            className="min-w-0 flex-1 cursor-pointer truncate text-sm font-normal"
                                                        >
                                                            {permission.name}
                                                        </Label>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    </div>
                                ),
                            )}
                        </div>
                    )}
                </div>
                <InputError
                    message={errors.permissions}
                    className="border-t px-4 py-2"
                />
            </div>
        </div>
    );

    if (isDesktop) {
        return (
            <Dialog open={open} onOpenChange={updateOpen}>
                <DialogTrigger asChild>{children}</DialogTrigger>
                <DialogContent className="flex max-h-[calc(100vh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl">
                    <DialogHeader className="shrink-0 border-b bg-muted/30 p-6 pb-4">
                        <DialogTitle>Edit role</DialogTitle>
                        <DialogDescription>
                            Update this role and the permissions it grants.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...RoleController.update.form({ id: role.id })}
                        options={{ preserveScroll: true }}
                        onSuccess={() => updateOpen(false)}
                        resetOnSuccess
                        className="flex flex-1 flex-col overflow-hidden"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="flex-1 overflow-y-auto px-6 py-4">
                                    {selectedPermissions.map(
                                        (permissionName) => (
                                            <input
                                                key={permissionName}
                                                type="hidden"
                                                name="permissions[]"
                                                value={permissionName}
                                            />
                                        ),
                                    )}
                                    {formFields(errors)}
                                </div>
                                <DialogFooter className="shrink-0 gap-2 border-t bg-muted/30 px-6 py-4">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => updateOpen(false)}
                                    >
                                        Cancel
                                    </Button>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? (
                                            <>
                                                <Spinner className="mr-2" />
                                                Saving...
                                            </>
                                        ) : (
                                            'Save changes'
                                        )}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        );
    }

    return (
        <Drawer open={open} onOpenChange={updateOpen}>
            <DrawerTrigger asChild>{children}</DrawerTrigger>
            <DrawerContent className="overflow-hidden">
                <DrawerHeader className="shrink-0 text-left">
                    <DrawerTitle>Edit role</DrawerTitle>
                    <DrawerDescription>
                        Update this role and the permissions it grants.
                    </DrawerDescription>
                </DrawerHeader>

                <Form
                    {...RoleController.update.form({ id: role.id })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => updateOpen(false)}
                    resetOnSuccess
                    className="flex flex-1 flex-col overflow-hidden"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="flex-1 overflow-y-auto px-4 py-4">
                                {selectedPermissions.map((permissionName) => (
                                    <input
                                        key={permissionName}
                                        type="hidden"
                                        name="permissions[]"
                                        value={permissionName}
                                    />
                                ))}
                                {formFields(errors)}
                            </div>
                            <DrawerFooter className="shrink-0 gap-2 border-t bg-muted/30 px-4 py-4">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => updateOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing ? (
                                        <>
                                            <Spinner className="mr-2" />
                                            Saving...
                                        </>
                                    ) : (
                                        'Save changes'
                                    )}
                                </Button>
                            </DrawerFooter>
                        </>
                    )}
                </Form>
            </DrawerContent>
        </Drawer>
    );
}
