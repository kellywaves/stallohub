import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';

export default function ReviewSection({
    title,
    onEdit,
    children,
}: {
    title: string;
    onEdit: () => void;
    children: ReactNode;
}) {
    return (
        <section className="grid gap-2">
            <div className="flex items-center justify-between">
                <h3 className="font-medium">{title}</h3>
                <Button type="button" variant="link" size="sm" onClick={onEdit}>
                    Edit
                </Button>
            </div>
            <dl className="grid gap-1 rounded-lg border p-4 text-sm">
                {children}
            </dl>
        </section>
    );
}
