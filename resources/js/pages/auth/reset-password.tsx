import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import OneTimeCodeInput from '@/components/one-time-code-input';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { request, update } from '@/routes/password';

type Props = {
    phone: string;
    status?: string;
    passwordRules: string;
};

export default function ResetPassword({ phone, status, passwordRules }: Props) {
    return (
        <>
            <Head title="Reset password" />

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}

            <p className="mb-6 text-center text-sm text-muted-foreground">
                Enter the 6-digit code we sent to {phone}, then choose a new
                password.
            </p>

            <Form
                {...update.form()}
                resetOnError={['code']}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="flex flex-col items-center space-y-3">
                            <OneTimeCodeInput
                                name="code"
                                disabled={processing}
                            />
                            <InputError message={errors.code} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">New password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                className="mt-1 block w-full"
                                placeholder="Password"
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
                                autoComplete="new-password"
                                className="mt-1 block w-full"
                                placeholder="Confirm password"
                                passwordrules={passwordRules}
                            />
                            <InputError
                                message={errors.password_confirmation}
                                className="mt-2"
                            />
                        </div>

                        <Button
                            type="submit"
                            className="mt-4 w-full"
                            disabled={processing}
                            data-test="reset-password-button"
                        >
                            {processing && <Spinner />}
                            Reset password
                        </Button>
                    </div>
                )}
            </Form>

            <div className="mt-6 text-center">
                <TextLink href={request()} className="text-sm">
                    Use a different number
                </TextLink>
            </div>
        </>
    );
}

ResetPassword.layout = {
    title: 'Reset password',
    description: 'Enter your code and a new password',
};
