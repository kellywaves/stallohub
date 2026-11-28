import { Form, Head } from '@inertiajs/react';
import { CalendarClock, Send } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Bubble, BubbleContent } from '@/components/ui/bubble';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldContent,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
    FieldLegend,
    FieldSet,
    FieldTitle,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Message, MessageContent } from '@/components/ui/message';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { smsLength } from '@/lib/sms';
import { create, index, store } from '@/routes/admin/broadcasts';

const MAX_LENGTH = 480;

/** What the preview fills each placeholder with. */
const SAMPLE_VALUES: Record<string, string> = {
    first_name: 'Ama',
    name: 'Ama Owusu',
    business_name: 'Ama Styles',
};

type StatusOption = { value: string; label: string; count: number };

function fillSample(body: string): string {
    return body.replace(
        /\{(\w+)\}/g,
        (match, key: string) => SAMPLE_VALUES[key] ?? match,
    );
}

export default function AdminCreateBroadcast({
    placeholders,
    statuses,
}: {
    placeholders: Record<string, string>;
    statuses: StatusOption[];
}) {
    const [body, setBody] = useState('');
    const [chosen, setChosen] = useState<string[]>(['active']);
    const [schedule, setSchedule] = useState(false);

    const preview = fillSample(body);
    const length = smsLength(preview);
    const reach = statuses
        .filter((status) =>
            (chosen.length === 0 ? ['active'] : chosen).includes(status.value),
        )
        .reduce((total, status) => total + status.count, 0);

    const toggle = (value: string, checked: boolean) =>
        setChosen((current) =>
            checked
                ? [...current, value]
                : current.filter((status) => status !== value),
        );

    return (
        <>
            <Head title="New broadcast" />

            <Form
                {...store.form()}
                transform={(data) => ({
                    ...data,
                    body,
                    audience: { type: 'businesses', statuses: chosen },
                    send_at: schedule ? data.send_at : '',
                })}
                disableWhileProcessing
                className="flex flex-col gap-6 p-4"
            >
                {({ errors, processing }) => (
                    <>
                        <Heading
                            title="New broadcast"
                            description="Text businesses from StalloHub. Each one gets it on the shop's phone, or the phone of the person who applied. Broadcasts don't use credits."
                        />

                        <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                            <Card>
                                <CardHeader>
                                    <CardTitle>Message</CardTitle>
                                    <CardDescription>
                                        Tap a placeholder to add it. Each
                                        business sees its own details.
                                    </CardDescription>
                                </CardHeader>

                                <CardContent>
                                    <FieldGroup>
                                        <Field data-invalid={!!errors.body}>
                                            <FieldLabel htmlFor="body">
                                                Text
                                            </FieldLabel>
                                            <Textarea
                                                id="body"
                                                rows={6}
                                                maxLength={MAX_LENGTH}
                                                value={body}
                                                onChange={(event) =>
                                                    setBody(event.target.value)
                                                }
                                                placeholder="Hi {first_name}, customers can now pay {business_name} online…"
                                                aria-invalid={!!errors.body}
                                                required
                                            />
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="flex flex-wrap gap-1.5">
                                                    {Object.entries(
                                                        placeholders,
                                                    ).map(([key, label]) => (
                                                        <Button
                                                            key={key}
                                                            type="button"
                                                            variant="outline"
                                                            size="xs"
                                                            title={label}
                                                            onClick={() =>
                                                                setBody(
                                                                    `${body}{${key}}`,
                                                                )
                                                            }
                                                        >
                                                            {`{${key}}`}
                                                        </Button>
                                                    ))}
                                                </div>
                                                <span className="text-xs text-muted-foreground tabular-nums">
                                                    {body.length}/{MAX_LENGTH}
                                                </span>
                                            </div>
                                            {length.encoding === 'ucs2' && (
                                                <FieldDescription className="text-amber-600">
                                                    A character like ₵ or an
                                                    emoji makes each text 70
                                                    characters instead of 160.
                                                    Write “GHS” instead of “₵”.
                                                </FieldDescription>
                                            )}
                                            <FieldError>
                                                {errors.body}
                                            </FieldError>
                                        </Field>

                                        <Separator />

                                        <FieldSet>
                                            <FieldLegend variant="label">
                                                Send to businesses that are
                                            </FieldLegend>
                                            <FieldDescription>
                                                Choose none to reach active
                                                businesses.
                                            </FieldDescription>
                                            <div className="grid gap-2 sm:grid-cols-2">
                                                {statuses.map((status) => {
                                                    const id = `status-${status.value}`;

                                                    return (
                                                        <FieldLabel
                                                            key={status.value}
                                                            htmlFor={id}
                                                        >
                                                            <Field orientation="horizontal">
                                                                <Checkbox
                                                                    id={id}
                                                                    checked={chosen.includes(
                                                                        status.value,
                                                                    )}
                                                                    onCheckedChange={(
                                                                        checked,
                                                                    ) =>
                                                                        toggle(
                                                                            status.value,
                                                                            checked ===
                                                                                true,
                                                                        )
                                                                    }
                                                                />
                                                                <FieldContent>
                                                                    <FieldTitle>
                                                                        {
                                                                            status.label
                                                                        }
                                                                    </FieldTitle>
                                                                    <FieldDescription>
                                                                        {status.count.toLocaleString()}{' '}
                                                                        {status.count ===
                                                                        1
                                                                            ? 'business'
                                                                            : 'businesses'}
                                                                    </FieldDescription>
                                                                </FieldContent>
                                                            </Field>
                                                        </FieldLabel>
                                                    );
                                                })}
                                            </div>
                                            <FieldError>
                                                {errors['audience.type'] ??
                                                    errors['audience.statuses']}
                                            </FieldError>
                                        </FieldSet>

                                        <Separator />

                                        <Field orientation="horizontal">
                                            <FieldContent>
                                                <FieldLabel htmlFor="schedule">
                                                    Send later
                                                </FieldLabel>
                                                <FieldDescription>
                                                    Off sends straight away.
                                                </FieldDescription>
                                            </FieldContent>
                                            <Switch
                                                id="schedule"
                                                checked={schedule}
                                                onCheckedChange={setSchedule}
                                            />
                                        </Field>

                                        {schedule && (
                                            <Field
                                                data-invalid={!!errors.send_at}
                                            >
                                                <FieldLabel htmlFor="send_at">
                                                    Date and time
                                                </FieldLabel>
                                                <Input
                                                    id="send_at"
                                                    name="send_at"
                                                    type="datetime-local"
                                                    aria-invalid={
                                                        !!errors.send_at
                                                    }
                                                    required
                                                />
                                                <FieldError>
                                                    {errors.send_at}
                                                </FieldError>
                                            </Field>
                                        )}
                                    </FieldGroup>
                                </CardContent>

                                <CardFooter className="justify-end gap-2">
                                    <Button
                                        type="submit"
                                        disabled={
                                            processing || body.trim() === ''
                                        }
                                    >
                                        {processing ? (
                                            <Spinner />
                                        ) : schedule ? (
                                            <CalendarClock />
                                        ) : (
                                            <Send />
                                        )}
                                        {schedule
                                            ? 'Schedule broadcast'
                                            : `Send to ${reach.toLocaleString()} now`}
                                    </Button>
                                </CardFooter>
                            </Card>

                            <Card className="lg:sticky lg:top-4">
                                <CardHeader>
                                    <CardTitle>Preview</CardTitle>
                                    <CardDescription>
                                        As “Ama Styles” would get it, sent as
                                        StalloHub.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="flex flex-col gap-4">
                                    <div className="flex min-h-40 flex-col justify-end bg-muted/40 p-3">
                                        {preview.trim() === '' ? (
                                            <p className="text-center text-sm text-muted-foreground">
                                                Your text appears here.
                                            </p>
                                        ) : (
                                            <Message>
                                                <MessageContent>
                                                    <Bubble variant="secondary">
                                                        <BubbleContent className="break-words whitespace-pre-wrap">
                                                            {preview}
                                                        </BubbleContent>
                                                    </Bubble>
                                                </MessageContent>
                                            </Message>
                                        )}
                                    </div>

                                    <dl className="grid grid-cols-2 gap-3 text-sm">
                                        <div className="grid gap-0.5">
                                            <dt className="text-muted-foreground">
                                                Businesses
                                            </dt>
                                            <dd className="font-medium tabular-nums">
                                                {reach.toLocaleString()}
                                            </dd>
                                        </div>
                                        <div className="grid gap-0.5">
                                            <dt className="text-muted-foreground">
                                                Texts each
                                            </dt>
                                            <dd className="flex items-center gap-1.5 font-medium tabular-nums">
                                                {preview.trim() === ''
                                                    ? '—'
                                                    : length.segments}
                                                {length.encoding === 'ucs2' &&
                                                    preview.trim() !== '' && (
                                                        <Badge variant="outline">
                                                            Unicode
                                                        </Badge>
                                                    )}
                                            </dd>
                                        </div>
                                    </dl>
                                </CardContent>
                            </Card>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

AdminCreateBroadcast.layout = {
    breadcrumbs: [
        { title: 'Broadcasts', href: index() },
        { title: 'New', href: create() },
    ],
};
