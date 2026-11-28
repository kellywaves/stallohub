import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import BroadcastBodyField from '@/components/broadcasts/broadcast-body-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { create, index, store } from '@/routes/admin/broadcasts';

type StatusOption = { value: string; label: string; count: number };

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
    const reach = statuses
        .filter((status) => chosen.includes(status.value))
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

            <div className="grid max-w-2xl gap-6 p-4">
                <Heading
                    title="New broadcast"
                    description="Goes to each business's phone, or the phone of the person who applied."
                />

                <Form
                    {...store.form()}
                    transform={(data) => ({
                        ...data,
                        audience: { type: 'businesses', statuses: chosen },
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
                                error={errors.body}
                            />

                            <fieldset className="grid gap-2">
                                <Label asChild>
                                    <legend>Businesses that are</legend>
                                </Label>
                                <div className="flex flex-wrap gap-x-4 gap-y-2">
                                    {statuses.map((status) => (
                                        <label
                                            key={status.value}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={chosen.includes(
                                                    status.value,
                                                )}
                                                onChange={(event) =>
                                                    toggle(
                                                        status.value,
                                                        event.target.checked,
                                                    )
                                                }
                                            />
                                            {status.label}{' '}
                                            <span className="text-muted-foreground">
                                                ({status.count})
                                            </span>
                                        </label>
                                    ))}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    About {reach.toLocaleString()} businesses.
                                    {chosen.length === 0 &&
                                        ' None chosen sends to active businesses.'}
                                </p>
                                <InputError
                                    message={
                                        errors['audience.type'] ??
                                        errors['audience.statuses']
                                    }
                                />
                            </fieldset>

                            <div className="grid gap-2">
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={schedule}
                                        onChange={(event) =>
                                            setSchedule(event.target.checked)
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
                                disabled={processing}
                                className="justify-self-start"
                            >
                                {processing && <Spinner />}
                                {schedule ? 'Schedule broadcast' : 'Send now'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

AdminCreateBroadcast.layout = {
    breadcrumbs: [
        { title: 'Broadcasts', href: index() },
        { title: 'New', href: create() },
    ],
};
