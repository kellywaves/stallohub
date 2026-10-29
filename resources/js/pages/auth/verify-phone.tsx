import { Form, Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import OneTimeCodeInput from '@/components/one-time-code-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send, store } from '@/routes/phone-verification';

const RESEND_SECONDS = 60;

export default function VerifyPhone({ phone }: { phone: string }) {
    const [secondsLeft, setSecondsLeft] = useState(RESEND_SECONDS);

    useEffect(() => {
        if (secondsLeft <= 0) {
            return;
        }

        const timer = setTimeout(() => setSecondsLeft(secondsLeft - 1), 1000);

        return () => clearTimeout(timer);
    }, [secondsLeft]);

    const resend = () => {
        router.post(
            send.url(),
            {},
            {
                preserveScroll: true,
                onSuccess: () => setSecondsLeft(RESEND_SECONDS),
            },
        );
    };

    return (
        <>
            <Head title="Verify your phone" />

            <p className="mb-6 text-center text-sm text-muted-foreground">
                We sent a 6-digit code to {phone}.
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

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Verify
                        </Button>
                    </>
                )}
            </Form>

            <div className="mt-6 space-y-4 text-center">
                <Button
                    type="button"
                    variant="secondary"
                    disabled={secondsLeft > 0}
                    onClick={resend}
                >
                    {secondsLeft > 0
                        ? `Resend code in ${secondsLeft}s`
                        : 'Resend code'}
                </Button>

                <TextLink href={logout()} className="mx-auto block text-sm">
                    Log out
                </TextLink>
            </div>
        </>
    );
}

VerifyPhone.layout = {
    title: 'Verify your phone',
    description: 'Enter the code we texted to confirm your phone number.',
};
