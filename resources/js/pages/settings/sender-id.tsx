import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, Clock } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { settingsMobileBack } from '@/layouts/settings/layout';
import { edit, store } from '@/routes/sender-id';

type Application = {
    id: string;
    sender_id: string;
    status: 'pending' | 'approved' | 'rejected' | 'retired';
    status_label: string;
    review_note: string | null;
    created_at: string | null;
};

interface Props {
    approvedSenderId: string | null;
    defaultSenderId: string;
    businessName: string;
    applications: Application[];
    hasPending: boolean;
}

export default function SenderIdSettings({
    approvedSenderId,
    defaultSenderId,
    businessName,
    applications,
    hasPending,
}: Props) {
    return (
        <>
            <Head title="Sender ID" />

            <h1 className="sr-only">Sender ID settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Sender ID"
                    description="The name customers see instead of a number when you text them"
                />

                {approvedSenderId ? (
                    <div className="flex gap-3 border p-4 text-sm">
                        <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                        <p>
                            Your messages are sent as{' '}
                            <span className="font-medium">
                                {approvedSenderId}
                            </span>
                            .
                        </p>
                    </div>
                ) : (
                    <div className="border p-4 text-sm text-muted-foreground">
                        Your messages are sent as {defaultSenderId} and start
                        with “{businessName}:” so customers know who is texting.
                    </div>
                )}

                {hasPending ? (
                    <div className="flex gap-3 border border-amber-500/40 bg-amber-500/5 p-4 text-sm">
                        <Clock className="mt-0.5 size-4 shrink-0 text-amber-600" />
                        <p>
                            Your sender ID is waiting for review. We will text
                            you when it is approved.
                        </p>
                    </div>
                ) : (
                    <Form
                        {...store.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        disableWhileProcessing
                        className="space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="sender_id">
                                        Sender ID you want
                                    </Label>
                                    <Input
                                        id="sender_id"
                                        name="sender_id"
                                        maxLength={11}
                                        autoComplete="off"
                                        placeholder="KofiKicks"
                                        required
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        3 to 11 letters, numbers or spaces.
                                        Usually your shop name.
                                    </p>
                                    <InputError message={errors.sender_id} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="purpose">
                                        What will you send?
                                    </Label>
                                    <Textarea
                                        id="purpose"
                                        name="purpose"
                                        rows={3}
                                        maxLength={500}
                                        placeholder="New arrivals, sales and restock news for our customers"
                                        required
                                    />
                                    <InputError message={errors.purpose} />
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    StalloHub registers it with our SMS
                                    provider, which usually takes 1–3 working
                                    days.
                                </p>

                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full sm:w-auto"
                                >
                                    {processing && <Spinner />}
                                    Apply for sender ID
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                {applications.length > 0 && (
                    <ul className="divide-y border-y text-sm">
                        {applications.map((application) => (
                            <li
                                key={application.id}
                                className="flex flex-wrap items-start justify-between gap-2 py-2.5"
                            >
                                <div>
                                    <p className="font-medium">
                                        {application.sender_id}
                                    </p>
                                    {application.review_note && (
                                        <p className="text-muted-foreground">
                                            {application.review_note}
                                        </p>
                                    )}
                                </div>
                                <Badge
                                    variant={
                                        application.status === 'approved'
                                            ? 'default'
                                            : 'secondary'
                                    }
                                >
                                    {application.status_label}
                                </Badge>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

SenderIdSettings.layout = {
    mobileBack: settingsMobileBack,
    breadcrumbs: [{ title: 'Sender ID', href: edit() }],
};
