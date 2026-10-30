import type { Option } from '@/components/admin/businesses/types';
import ReviewRow from './review-row';
import ReviewSection from './review-section';
import type { ImagePreviews, OnboardingForm } from './types';

interface Props {
    data: OnboardingForm;
    businessTypes: Option[];
    previews: ImagePreviews;
    onEditStep: (step: number) => void;
}

export default function ReviewStep({
    data,
    businessTypes,
    previews,
    onEditStep,
}: Props) {
    const selectedTypeLabel =
        businessTypes.find((type) => type.value === data.type)?.label ?? '—';

    return (
        <div className="grid gap-6">
            {(previews.cover || previews.logo) && (
                <div className="relative pb-8">
                    <div className="aspect-[3/1] overflow-hidden rounded-lg border bg-muted">
                        {previews.cover && (
                            <img
                                src={previews.cover}
                                alt="Cover preview"
                                className="size-full object-cover"
                            />
                        )}
                    </div>
                    {previews.logo && (
                        <img
                            src={previews.logo}
                            alt="Logo preview"
                            className="absolute bottom-0 left-4 size-16 rounded-lg border-2 border-background bg-background object-contain"
                        />
                    )}
                </div>
            )}

            <ReviewSection title="Business" onEdit={() => onEditStep(0)}>
                <ReviewRow label="Name" value={data.name} />
                <ReviewRow label="Type" value={selectedTypeLabel} />
                <ReviewRow label="Email" value={data.email} />
                <ReviewRow label="Phone" value={data.phone} />
                <ReviewRow
                    label="Location"
                    value={[data.address, data.city, data.region, data.country]
                        .filter(Boolean)
                        .join(', ')}
                />
                <ReviewRow label="Currency" value={data.currency} />
            </ReviewSection>

            <ReviewSection title="Owner" onEdit={() => onEditStep(1)}>
                <ReviewRow label="Name" value={data.owner_name} />
                <ReviewRow label="Phone" value={data.owner_phone} />
                <ReviewRow label="Email" value={data.owner_email} />
            </ReviewSection>

            <p className="text-sm text-muted-foreground">
                The business will be created as <strong>pending</strong> and an
                invitation valid for 7 days will be texted to {data.owner_phone}
                {data.owner_email !== '' &&
                    ` and emailed to ${data.owner_email}`}
                .
            </p>
        </div>
    );
}
