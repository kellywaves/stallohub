import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { roleLabel } from '@/lib/roles';
import { store as storeInvitation } from '@/routes/team/invitations';

interface InviteMemberDialogProps {
    assignableRoles: string[];
    children: ReactNode;
}

export default function InviteMemberDialog({
    assignableRoles,
    children,
}: InviteMemberDialogProps) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Invite a team member</DialogTitle>
                    <DialogDescription>
                        They'll get a text message with a link to join, and an
                        email too if you add one. The link expires after 7 days.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...storeInvitation.form()}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess
                    disableWhileProcessing
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="invite_name">Name</Label>
                                <Input
                                    id="invite_name"
                                    name="name"
                                    required
                                    autoFocus
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="invite_phone">Phone</Label>
                                <Input
                                    id="invite_phone"
                                    name="phone"
                                    type="tel"
                                    autoComplete="tel"
                                    placeholder="024 123 4567"
                                    required
                                />
                                <InputError message={errors.phone} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="invite_email">
                                    Email{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Input
                                    id="invite_email"
                                    name="email"
                                    type="email"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="invite_role">Role</Label>
                                <NativeSelect
                                    id="invite_role"
                                    name="role"
                                    defaultValue={assignableRoles.at(-1)}
                                    className="w-full"
                                >
                                    {assignableRoles.map((role) => (
                                        <NativeSelectOption
                                            key={role}
                                            value={role}
                                        >
                                            {roleLabel(role)}
                                        </NativeSelectOption>
                                    ))}
                                </NativeSelect>
                                <InputError message={errors.role} />
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Send invitation
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
