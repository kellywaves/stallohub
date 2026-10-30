import { Form, Head } from '@inertiajs/react';
import type { InvitationSummary } from '@/components/admin/businesses/types';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes/invitations';

type Props = {
    token: string;
    invitation: InvitationSummary;
    passwordRules: string;
};

export default function RegisterFromInvitation({
    token,
    invitation,
    passwordRules,
}: Props) {
    return (
        <>
            <Head title={`Join ${invitation.business}`} />

            <div className="mb-6 rounded-lg border bg-muted/40 p-4 text-sm">
                You've been invited to <strong>{invitation.business}</strong> as{' '}
                <strong>{invitation.role}</strong>. Set a password to activate
                your account.
            </div>

            <Form
                {...register.form(token)}
                resetOnError={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="grid gap-2">
                            <Label htmlFor="phone">Phone number</Label>
                            <Input
                                id="phone"
                                type="tel"
                                value={invitation.phone}
                                disabled
                                readOnly
                            />
                        </div>

                        {invitation.email && (
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={invitation.email}
                                    disabled
                                    readOnly
                                />
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                name="name"
                                required
                                autoFocus
                                autoComplete="name"
                                defaultValue={invitation.name ?? ''}
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirm password
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>

                        <Button type="submit" className="w-full">
                            {processing && <Spinner />}
                            Activate account
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

RegisterFromInvitation.layout = {
    title: 'Activate your account',
    description: 'Finish setting up your account to get started',
};
