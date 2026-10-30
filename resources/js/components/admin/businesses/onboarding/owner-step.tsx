import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import FormField from './form-field';
import type { FieldBinder, OnboardingFormProps } from './types';

interface Props {
    form: OnboardingFormProps;
    field: FieldBinder;
}

export default function OwnerStep({ form, field }: Props) {
    return (
        <div className="grid gap-4">
            <p className="text-sm text-muted-foreground">
                We'll text this person a link to activate the business, and
                email it too if you add an email. If they already have an
                account, they'll accept after logging in.
            </p>

            <FormField
                label="Owner name"
                htmlFor="owner_name"
                error={form.errors.owner_name}
            >
                <Input
                    {...field('owner_name')}
                    placeholder="Kofi Mensah"
                    autoFocus
                />
            </FormField>

            <FormField
                label="Owner phone"
                htmlFor="owner_phone"
                error={form.errors.owner_phone}
            >
                <Input
                    {...field('owner_phone')}
                    type="tel"
                    autoComplete="tel"
                    placeholder="024 111 1111"
                />
            </FormField>

            <FormField
                label="Owner email"
                htmlFor="owner_email"
                error={form.errors.owner_email}
                optional
            >
                <Input
                    {...field('owner_email')}
                    type="email"
                    placeholder="kofi@example.com"
                />
            </FormField>

            {form.data.email !== '' && form.data.owner_email === '' && (
                <Button
                    type="button"
                    variant="link"
                    className="justify-self-start px-0"
                    onClick={() => form.setData('owner_email', form.data.email)}
                >
                    Use the business email ({form.data.email})
                </Button>
            )}
        </div>
    );
}
