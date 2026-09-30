import { Link } from '@inertiajs/react';
import { CircleAlert, Clock, XCircle } from 'lucide-react';
import { useCurrentBusiness } from '@/lib/can';
import { show as onboardingShow } from '@/routes/onboarding';
import { edit as editApplicationDetails } from '@/routes/onboarding/details';

/**
 * Explains why a self-onboarded business is not live yet: it is being reviewed, needs changes,
 * or was not approved.
 */
export default function BusinessReviewBanner() {
    const business = useCurrentBusiness();

    if (!business) {
        return null;
    }

    if (business.status === 'under_review') {
        return (
            <div className="mx-4 mt-4 flex gap-3 rounded-lg border border-sky-500/40 bg-sky-500/5 p-4 text-sm">
                <Clock className="mt-0.5 size-4 shrink-0 text-sky-600" />
                <div>
                    <p className="font-medium">
                        We're reviewing {business.name}
                    </p>
                    <p className="text-muted-foreground">
                        Keep adding products while you wait. Your store goes
                        live and can take orders once it's approved; we'll email
                        you.
                    </p>
                </div>
            </div>
        );
    }

    if (business.status === 'changes_requested') {
        return (
            <div className="mx-4 mt-4 flex gap-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4 text-sm">
                <CircleAlert className="mt-0.5 size-4 shrink-0 text-amber-600" />
                <div className="grid gap-1">
                    <p className="font-medium">
                        Please update your application
                    </p>
                    {business.review_note && (
                        <p className="whitespace-pre-line text-muted-foreground">
                            {business.review_note}
                        </p>
                    )}
                    <Link
                        href={editApplicationDetails()}
                        className="font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Update and resubmit
                    </Link>
                </div>
            </div>
        );
    }

    if (business.status === 'rejected') {
        return (
            <div className="mx-4 mt-4 flex gap-3 rounded-lg border border-destructive/30 bg-destructive/5 p-4 text-sm">
                <XCircle className="mt-0.5 size-4 shrink-0 text-destructive" />
                <div className="grid gap-1">
                    <p className="font-medium">
                        {business.name} was not approved
                    </p>
                    {business.review_note && (
                        <p className="whitespace-pre-line text-muted-foreground">
                            {business.review_note}
                        </p>
                    )}
                    <Link
                        href={onboardingShow()}
                        className="font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Start a new application
                    </Link>
                </div>
            </div>
        );
    }

    return null;
}
