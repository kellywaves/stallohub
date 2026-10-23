import { ImageIcon, X } from 'lucide-react';
import { useRef } from 'react';
import type { ChangeEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { ImageName } from './types';

export default function ImagePicker({
    name,
    label,
    hint,
    preview,
    error,
    onChange,
    wide = false,
}: {
    name: ImageName;
    label: string;
    hint: string;
    preview: string | null;
    error?: string;
    onChange: (file: File | null) => void;
    wide?: boolean;
}) {
    const fileInput = useRef<HTMLInputElement>(null);

    const choose = (event: ChangeEvent<HTMLInputElement>) =>
        onChange(event.target.files?.[0] ?? null);

    const clear = () => {
        if (fileInput.current) {
            fileInput.current.value = '';
        }

        onChange(null);
    };

    return (
        <div
            className={cn(
                'sm:col-span-2',
                wide ? 'grid gap-3' : 'flex items-center gap-4',
            )}
        >
            <div
                className={cn(
                    'flex shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted',
                    wide ? 'aspect-[3/1] w-full' : 'size-20',
                )}
            >
                {preview ? (
                    <img
                        src={preview}
                        alt=""
                        className={cn(
                            'size-full',
                            wide ? 'object-cover' : 'object-contain',
                        )}
                    />
                ) : (
                    <ImageIcon className="size-6 text-muted-foreground" />
                )}
            </div>
            <div className="grid flex-1 gap-2">
                <Label htmlFor={name}>
                    {label}{' '}
                    <span className="font-normal text-muted-foreground">
                        (optional · {hint})
                    </span>
                </Label>
                <div className="flex gap-2">
                    <Input
                        ref={fileInput}
                        id={name}
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        onChange={choose}
                    />
                    {preview && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            title={`Remove ${label.toLowerCase()}`}
                            onClick={clear}
                        >
                            <X className="size-4" />
                        </Button>
                    )}
                </div>
                <InputError message={error} />
            </div>
        </div>
    );
}
