import { Form } from '@inertiajs/react';
import { Mail, ShieldCheck, User as UserIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import UserController from '@/actions/App/Http/Controllers/UserController';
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
import type { UserRole } from './types';

interface CreateUserDialogProps {
    availableRoles: UserRole[];
    children: ReactNode;
}

export default function CreateUserDialog({
    availableRoles,
    children,
}: CreateUserDialogProps) {
    const [open, setOpen] = useState(false);
    const [selectedRoles, setSelectedRoles] = useState<string[]>([]);
    const isDesktop = useMediaQuery('(min-width: 768px)');

    const updateOpen = (nextOpen: boolean) => {
        setOpen(nextOpen);

        if (!nextOpen) {
            setSelectedRoles([]);
        }
    };

    const toggleRole = (roleName: string, checked: boolean) => {
        setSelectedRoles((current) => {
            if (checked) {
                return current.includes(roleName)
                    ? current
                    : [...current, roleName];
            }

            return current.filter((name) => name !== roleName);
        });
    };

    const formFields = (errors: Record<string, string | undefined>) => (
        <div className="space-y-5">
            <div className="mt-5  border bg-muted/30 p-4">
                <div className="mb-3 flex items-start gap-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
                        <UserIcon className="size-4" />
                    </span>
                    <div className="min-w-0">
                        <Label
                            htmlFor="create-name"
                            className="text-sm font-semibold"
                        >
                            Full name
                        </Label>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            The user's display name across the app.
                        </p>
                    </div>
                </div>
                <Input
                    id="create-name"
                    name="name"
                    type="text"
                    placeholder="Jane Smith"
                    required
                    autoFocus
                />
                <InputError message={errors.name} className="mt-1" />
            </div>

            <div className=" border bg-muted/30 p-4">
                <div className="mb-3 flex items-start gap-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
                        <Mail className="size-4" />
                    </span>
                    <div className="min-w-0">
                        <Label
                            htmlFor="create-email"
                            className="text-sm font-semibold"
                        >
                            Email address
                        </Label>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Used to sign in and receive notifications.
                        </p>
                    </div>
                </div>
                <Input
                    id="create-email"
                    name="email"
                    type="email"
                    placeholder="jane@example.com"
                    required
                />
                <InputError message={errors.email} className="mt-1" />
            </div>

            <div className="space-y-3  border bg-muted/30 p-4">
                <div className="flex items-start gap-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
                        <ShieldCheck className="size-4" />
                    </span>
                    <div className="min-w-0">
                        <Label className="text-sm font-semibold">
                            Password
                        </Label>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Minimum 8 characters.
                        </p>
                    </div>
                </div>
                <div className="space-y-2">
                    <Input
                        name="password"
                        type="password"
                        placeholder="Password"
                        required
                        autoComplete="new-password"
                    />
                    <InputError message={errors.password} className="mt-1" />
                    <Input
                        name="password_confirmation"
                        type="password"
                        placeholder="Confirm password"
                        required
                        autoComplete="new-password"
                    />
                </div>
            </div>

            {availableRoles.length > 0 && (
                <div className="overflow-hidden  border">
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
                                    {selectedRoles.length} of{' '}
                                    {availableRoles.length} selected
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="p-2">
                        <div className="grid gap-1">
                            {availableRoles.map((role) => {
                                const isSelected = selectedRoles.includes(
                                    role.name,
                                );

                                return (
                                    <div
                                        key={role.id}
                                        className={cn(
                                            'flex items-center gap-3 rounded-md border border-transparent px-3 py-2 text-sm transition-colors hover:bg-muted/70',
                                            isSelected &&
                                                'border-primary/20 bg-primary/5 text-foreground',
                                        )}
                                    >
                                        <Checkbox
                                            id={`create-role-${role.id}`}
                                            checked={isSelected}
                                            onCheckedChange={(checked) =>
                                                toggleRole(
                                                    role.name,
                                                    checked === true,
                                                )
                                            }
                                        />
                                        <Label
                                            htmlFor={`create-role-${role.id}`}
                                            className="min-w-0 flex-1 cursor-pointer truncate text-sm font-normal"
                                        >
                                            {role.name}
                                        </Label>
                                        <Badge
                                            variant="outline"
                                            className="text-xs"
                                        >
                                            {role.guard_name}
                                        </Badge>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                    <InputError
                        message={errors.roles}
                        className="border-t px-4 py-2"
                    />
                </div>
            )}
        </div>
    );

    if (isDesktop) {
        return (
            <Dialog open={open} onOpenChange={updateOpen}>
                <DialogTrigger asChild>{children}</DialogTrigger>
                <DialogContent className="flex max-h-[calc(100vh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg">
                    <DialogHeader className="shrink-0 border-b bg-muted/30 p-6 pb-4">
                        <DialogTitle>Create user</DialogTitle>
                        <DialogDescription>
                            Add a new user and assign their roles.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...UserController.store.form()}
                        options={{ preserveScroll: true }}
                        onSuccess={() => updateOpen(false)}
                        resetOnSuccess
                        className="flex flex-1 flex-col overflow-hidden"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="flex-1 overflow-y-auto px-6 py-4">
                                    {selectedRoles.map((roleName) => (
                                        <input
                                            key={roleName}
                                            type="hidden"
                                            name="roles[]"
                                            value={roleName}
                                        />
                                    ))}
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
                                                Creating...
                                            </>
                                        ) : (
                                            'Create User'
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
                    <DrawerTitle>Create user</DrawerTitle>
                    <DrawerDescription>
                        Add a new user and assign their roles.
                    </DrawerDescription>
                </DrawerHeader>

                <Form
                    {...UserController.store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => updateOpen(false)}
                    resetOnSuccess
                    className="flex flex-1 flex-col overflow-hidden"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="flex-1 overflow-y-auto px-4 py-4">
                                {selectedRoles.map((roleName) => (
                                    <input
                                        key={roleName}
                                        type="hidden"
                                        name="roles[]"
                                        value={roleName}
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
                                            Creating...
                                        </>
                                    ) : (
                                        'Create User'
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
