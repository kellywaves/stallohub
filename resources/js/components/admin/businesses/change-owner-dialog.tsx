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
import { Spinner } from '@/components/ui/spinner';
import { update as updateOwner } from '@/routes/admin/businesses/owner';

interface ChangeOwnerDialogProps {
    businessSlug: string;
    children: ReactNode;
}

export default function ChangeOwnerDialog({
    businessSlug,
    children,
}: ChangeOwnerDialogProps) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Change owner</DialogTitle>
                    <DialogDescription>
                        The current owner invitation will be revoked and a new
                        one texted to this person, and emailed too if you add an
                        email.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...updateOwner.form(businessSlug)}
                    onSuccess={() => setOpen(false)}
                    disableWhileProcessing
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="owner_name">Owner name</Label>
                                <Input
                                    id="owner_name"
                                    name="owner_name"
                                    required
                                />
                                <InputError message={errors.owner_name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="owner_phone">Owner phone</Label>
                                <Input
                                    id="owner_phone"
                                    name="owner_phone"
                                    type="tel"
                                    autoComplete="tel"
                                    placeholder="024 111 1111"
                                    required
                                />
                                <InputError message={errors.owner_phone} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="owner_email">
                                    Owner email{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Input
                                    id="owner_email"
                                    name="owner_email"
                                    type="email"
                                />
                                <InputError message={errors.owner_email} />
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
