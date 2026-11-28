import { Form, Head, Link, useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import BroadcastBodyField from '@/components/broadcasts/broadcast-body-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { create, estimate, index, store } from '@/routes/broadcasts';
import { edit as editSenderId } from '@/routes/sender-id';

type Estimate = {
    recipients: number;
    segments_per_message: number;
    credits: number;
    balance: number;
};

interface Props {
    placeholders: Record<string, string>;
    credits: number;
    creditPrice: string;
    payTo: { number: string; name: string };
    senderId: string | null;
    defaultSenderId: string;
    businessName: string;
    customersCount: number;
}

export default function CreateBroadcast({
    placeholders,
    credits,
    creditPrice,
    payTo,
    senderId,
    defaultSenderId,
    businessName,
    customersCount,
}: Props) {
    const [body, setBody] = useState('');
    const [days, setDays] = useState('');
    const [schedule, setSchedule] = useState(false);
    const http = useHttp<
        { body: string; audience: { ordered_within_days: string } },
        Estimate
    >({ body: '', audience: { ordered_within_days: '' } });
    const [result, setResult] = useState<Estimate | null>(null);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            http.transform(() => ({
                body,
                audience: { ordered_within_days: days },
            }));
            http.post(estimate.url(), {
                onSuccess: (response) => setResult(response),
            });
        }, 400);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [body, days]);

    const shortBy = result ? Math.max(0, result.credits - credits) : 0;

    return (
        <>
            <Head title="New message" />

            <div className="grid gap-6 p-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div className="grid content-start gap-6">
                    <Heading
                        title="New message"
                        description={`Goes to your customers who get promotional texts (${customersCount.toLocaleString()} now).`}
                    />

                    <Form
                        {...store.form()}
                        transform={(data) => ({
                            ...data,
                            send_at: schedule ? data.send_at : '',
                        })}
                        disableWhileProcessing
                        className="grid gap-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <BroadcastBodyField
                                    value={body}
                                    onChange={setBody}
                                    placeholders={placeholders}
                                    prefix={senderId ? '' : `${businessName}: `}
                                    error={errors.body}
                                />

                                <input
                                    type="hidden"
                                    name="audience[type]"
                                    value="customers"
                                />
                                <div className="grid gap-2">
                                    <Label htmlFor="ordered_within_days">
                                        Who gets it
                                    </Label>
                                    <NativeSelect
                                        id="ordered_within_days"
                                        name="audience[ordered_within_days]"
                                        className="w-full"
                                        value={days}
                                        onChange={(event) =>
                                            setDays(event.target.value)
                                        }
                                    >
                                        <NativeSelectOption value="">
                                            All customers
                                        </NativeSelectOption>
                                        <NativeSelectOption value="30">
                                            Ordered in the last 30 days
                                        </NativeSelectOption>
                                        <NativeSelectOption value="90">
                                            Ordered in the last 90 days
                                        </NativeSelectOption>
                                        <NativeSelectOption value="365">
                                            Ordered in the last year
                                        </NativeSelectOption>
                                    </NativeSelect>
                                    <InputError
                                        message={
                                            errors[
                                                'audience.ordered_within_days'
                                            ]
                                        }
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={schedule}
                                            onChange={(event) =>
                                                setSchedule(
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        Send later
                                    </label>
                                    {schedule && (
                                        <Input
                                            id="send_at"
                                            name="send_at"
                                            type="datetime-local"
                                            required
                                        />
                                    )}
                                    <InputError message={errors.send_at} />
                                </div>

                                <Button
                                    type="submit"
                                    disabled={processing || shortBy > 0}
                                    className="justify-self-start"
                                >
                                    {processing && <Spinner />}
                                    {schedule ? 'Schedule message' : 'Send now'}
                                </Button>
                            </>
                        )}
                    </Form>
                </div>

                <div className="grid content-start gap-4">
                    <Card size="sm">
                        <CardHeader>
                            <CardTitle>Cost</CardTitle>
                            <CardDescription>
                                One credit sends one segment to one customer.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-1 text-sm">
                            <div className="flex justify-between">
                                <span>Recipients</span>
                                <span className="tabular-nums">
                                    {result?.recipients ?? '—'}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span>Segments each</span>
                                <span className="tabular-nums">
                                    {result?.segments_per_message ?? '—'}
                                </span>
                            </div>
                            <div className="flex justify-between font-semibold">
                                <span>About</span>
                                <span className="tabular-nums">
                                    {result
                                        ? `${result.credits.toLocaleString()} credits`
                                        : '—'}
                                </span>
                            </div>
                            <div className="flex justify-between text-muted-foreground">
                                <span>You have</span>
                                <span className="tabular-nums">
                                    {credits.toLocaleString()} credits
                                </span>
                            </div>
                            {shortBy > 0 && (
                                <p className="pt-1 text-destructive">
                                    You need {shortBy.toLocaleString()} more
                                    credits.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <Card size="sm">
                        <CardHeader>
                            <CardTitle>Buy credits</CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm text-muted-foreground">
                            Each credit costs GHS {creditPrice}. Send mobile
                            money to {payTo.number} ({payTo.name}) with your
                            shop name as the reference. StalloHub adds the
                            credits and texts you the new balance.
                        </CardContent>
                    </Card>

                    <Card size="sm">
                        <CardHeader>
                            <CardTitle>Sender</CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm text-muted-foreground">
                            {senderId ? (
                                <>Sent as {senderId}.</>
                            ) : (
                                <>
                                    Sent as {defaultSenderId}, starting with
                                    your shop name.{' '}
                                    <Link
                                        href={editSenderId()}
                                        className="underline underline-offset-4"
                                    >
                                        Apply for your own sender ID
                                    </Link>
                                </>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

CreateBroadcast.layout = {
    breadcrumbs: [
        { title: 'Messages', href: index() },
        { title: 'New', href: create() },
    ],
};
