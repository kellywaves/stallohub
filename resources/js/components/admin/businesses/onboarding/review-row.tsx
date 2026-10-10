export default function ReviewRow({
    label,
    value,
}: {
    label: string;
    value: string;
}) {
    return (
        <div className="grid grid-cols-3 gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="col-span-2 break-words">{value || '—'}</dd>
        </div>
    );
}
