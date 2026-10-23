import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';
import { steps } from './steps';

export default function StepIndicator({ step }: { step: number }) {
    return (
        <ol className="flex flex-wrap gap-2">
            {steps.map((candidate, index) => (
                <li
                    key={candidate.title}
                    className={cn(
                        'flex items-center gap-2 rounded-full border px-3 py-1 text-sm',
                        index === step &&
                            'border-primary bg-primary text-primary-foreground',
                        index < step && 'text-muted-foreground',
                    )}
                >
                    {index < step ? (
                        <Check className="size-3.5" />
                    ) : (
                        <span className="text-xs">{index + 1}</span>
                    )}
                    {candidate.title}
                </li>
            ))}
        </ol>
    );
}
