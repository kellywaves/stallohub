import { Head, Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';
import { home, logout } from '@/routes';
import { review } from '@/routes/onboarding';
import { edit as detailsEdit } from '@/routes/onboarding/details';
import { edit as paymentEdit } from '@/routes/onboarding/payment';
import { edit as storefrontEdit } from '@/routes/onboarding/storefront';
import type { RouteDefinition } from '@/wayfinder';

export type OnboardingStep =
    | 'business'
    | 'details'
    | 'store'
    | 'payment'
    | 'review';

const steps: Array<{
    key: OnboardingStep;
    title: string;
    href?: () => RouteDefinition<'get'>;
}> = [
    { key: 'business', title: 'Create business' },
    { key: 'details', title: 'Business details', href: detailsEdit },
    { key: 'store', title: 'Store setup', href: storefrontEdit },
    { key: 'payment', title: 'Payment setup', href: paymentEdit },
    { key: 'review', title: 'Review & submit', href: review },
];

export type ApplicationSummary = {
    name: string;
    status: string;
    status_label: string;
    review_note: string | null;
};

/**
 * The frame around every self-onboarding step: progress across the top, one step's form below.
 * Steps after "Create business" can be revisited once the business exists.
 */
export default function OnboardingShell({
    step,
    title,
    description,
    application,
    children,
}: {
    step: OnboardingStep;
    title: string;
    description: string;
    application?: ApplicationSummary;
    children: ReactNode;
}) {
    const currentIndex = steps.findIndex((candidate) => candidate.key === step);
    const canNavigate = application !== undefined;

    return (
        <>
            <Head title={title} />

            <div className="min-h-svh bg-muted/40">
                <header className="border-b bg-background">
                    <div className="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-3">
                        <Link
                            href={home()}
                            className="flex items-center gap-2 font-semibold"
                        >
                            <AppLogoIcon className="size-6 fill-current" />
                            {import.meta.env.VITE_APP_NAME ?? 'StalloHub'}
                        </Link>
                        <Link
                            href={logout()}
                            as="button"
                            className="text-sm text-muted-foreground hover:text-foreground"
                        >
                            Save & log out
                        </Link>
                    </div>
                </header>

                <main className="mx-auto grid max-w-3xl gap-6 px-4 py-6">
                    <ol className="flex gap-2 overflow-x-auto pb-1">
                        {steps.map((candidate, index) => {
                            const isDone = index < currentIndex;
                            const isCurrent = index === currentIndex;
                            const label = (
                                <>
                                    {isDone ? (
                                        <Check className="size-3.5" />
                                    ) : (
                                        <span className="text-xs">
                                            {index + 1}
                                        </span>
                                    )}
                                    {candidate.title}
                                </>
                            );
                            const className = cn(
                                'flex shrink-0 items-center gap-2 rounded-full border px-3 py-1 text-sm whitespace-nowrap',
                                isCurrent &&
                                    'border-primary bg-primary text-primary-foreground',
                                !isCurrent &&
                                    'bg-background text-muted-foreground',
                            );

                            return (
                                <li key={candidate.key}>
                                    {canNavigate &&
                                    candidate.href &&
                                    !isCurrent ? (
                                        <Link
                                            href={candidate.href()}
                                            className={cn(
                                                className,
                                                'hover:text-foreground',
                                            )}
                                        >
                                            {label}
                                        </Link>
                                    ) : (
                                        <span
                                            className={className}
                                            aria-current={
                                                isCurrent ? 'step' : undefined
                                            }
                                        >
                                            {label}
                                        </span>
                                    )}
                                </li>
                            );
                        })}
                    </ol>

                    {application?.status === 'changes_requested' &&
                        application.review_note && (
                            <div className="rounded-lg border border-amber-500/40 bg-amber-500/5 p-4 text-sm">
                                <p className="font-medium">
                                    Changes requested by our team
                                </p>
                                <p className="whitespace-pre-line text-muted-foreground">
                                    {application.review_note}
                                </p>
                            </div>
                        )}

                    <section className="grid gap-6 rounded-xl border bg-background p-5 sm:p-6">
                        <div>
                            <h1 className="text-xl font-semibold">{title}</h1>
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                        {children}
                    </section>
                </main>
            </div>
        </>
    );
}
