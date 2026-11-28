import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { smsLength } from '@/lib/sms';

export const MAX_BROADCAST_LENGTH = 480;

/**
 * The message box of a broadcast: placeholders to tap in, and a live count of characters and
 * SMS segments, warning when ₵ or an emoji makes every segment shorter.
 */
export default function BroadcastBodyField({
    value,
    onChange,
    placeholders,
    prefix = '',
    error,
}: {
    value: string;
    onChange: (value: string) => void;
    placeholders: Record<string, string>;
    prefix?: string;
    error?: string;
}) {
    const length = smsLength(prefix + value);

    return (
        <div className="grid gap-2">
            <Label htmlFor="body">Message</Label>
            <Textarea
                id="body"
                name="body"
                rows={5}
                maxLength={MAX_BROADCAST_LENGTH}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder="New stock is in! Visit us this week for 10% off."
                required
            />
            <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                <div className="flex flex-wrap gap-1">
                    {Object.entries(placeholders).map(([key, label]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => onChange(`${value}{${key}}`)}
                        >
                            <Badge variant="outline" title={label}>
                                {`{${key}}`}
                            </Badge>
                        </button>
                    ))}
                </div>
                <span className="tabular-nums">
                    {value.length}/{MAX_BROADCAST_LENGTH} · {length.segments}{' '}
                    {length.segments === 1 ? 'segment' : 'segments'}
                </span>
            </div>
            {length.encoding === 'ucs2' && (
                <p className="text-xs text-amber-600">
                    A character like ₵ or an emoji makes each segment 70
                    characters instead of 160, so the text costs more. Write
                    “GHS” instead of “₵” to save credits.
                </p>
            )}
            {prefix && (
                <p className="text-xs text-muted-foreground">
                    Starts with “{prefix.trim()}” so customers know who is
                    texting.
                </p>
            )}
            <InputError message={error} />
        </div>
    );
}
