import { Form } from '@inertiajs/react';
import { XCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import OnboardingShell from '@/components/onboarding/onboarding-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { start } from '@/routes/onboarding';

interface Props {
    businessTypes: Array<{ value: string; label: string }>;
    rejected: { name: string; review_note: string | null } | null;
}

export default function StartApplication({ businessTypes, rejected }: Props) {
    return (
        <OnboardingShell
            step="business"
            title="Create your business"
            description="Tell us what you sell. You can change these details before you submit."
        >
            {rejected && (
                <div className="flex gap-3 rounded-lg border border-destructive/30 bg-destructive/5 p-4 text-sm">
                    <XCircle className="mt-0.5 size-4 shrink-0 text-destructive" />
                    <div>
                        <p className="font-medium">
                            Your application for {rejected.name} was not
                            approved
                        </p>
                        {rejected.review_note && (
                            <p className="whitespace-pre-line text-muted-foreground">
                                {rejected.review_note}
                            </p>
                        )}
                        <p className="mt-1 text-muted-foreground">
                            You're welcome to apply again below.
                        </p>
                    </div>
                </div>
            )}

            <Form
                {...start.form()}
                disableWhileProcessing
                className="grid gap-5"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="name">Business name</Label>
                            <Input
                                id="name"
                                name="name"
                                placeholder="Kofi Threads"
                                autoFocus
                                required
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="type">What do you sell?</Label>
                            <NativeSelect
                                id="type"
                                name="type"
                                className="w-full"
                                defaultValue=""
                                required
                            >
                                <NativeSelectOption value="">
                                    Select a type
                                </NativeSelectOption>
                                {businessTypes.map((type) => (
                                    <NativeSelectOption
                                        key={type.value}
                                        value={type.value}
                                    >
                                        {type.label}
                                    </NativeSelectOption>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.type} />
                        </div>

                        <Button
                            type="submit"
                            className="justify-self-start"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Create business
                        </Button>
                    </>
                )}
            </Form>
        </OnboardingShell>
    );
}
