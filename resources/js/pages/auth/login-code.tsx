import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import OneTimeCodeInput from '@/components/one-time-code-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/login-code';

type Props = {
    phone: string;
    status?: string;
};

export default function LoginCode({ phone, status }: Props) {
    return (
        <>
            <Head title="Enter your code" />

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}

            <p className="mb-6 text-center text-sm text-muted-foreground">
                Enter the 6-digit code we sent to {phone}.
            </p>

            <Form {...store.form()} resetOnError className="space-y-6">
                {({ errors, processing }) => (
                    <>
                        <div className="flex flex-col items-center space-y-3">
                            <OneTimeCodeInput
                                name="code"
                                disabled={processing}
                            />
                            <InputError message={errors.code} />
                        </div>

                        <div className="flex items-center justify-center space-x-3">
                            <Checkbox id="remember" name="remember" />
                            <Label htmlFor="remember">Remember me</Label>
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Log in
                        </Button>
                    </>
                )}
            </Form>

            <div className="mt-6 text-center">
                <TextLink href={login()} className="text-sm">
                    Use a different number
                </TextLink>
            </div>
        </>
    );
}

LoginCode.layout = {
    title: 'Enter your code',
    description: 'We texted you a code to log in.',
};
