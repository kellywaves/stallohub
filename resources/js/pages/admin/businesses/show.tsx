import { Head, Link } from '@inertiajs/react';
import { Mail, Pencil, RotateCw, UserRoundPen, X } from 'lucide-react';
import ApplicationReviewCard from '@/components/admin/businesses/application-review-card';
import type { BusinessApplication } from '@/components/admin/businesses/application-review-card';
import BusinessStatusBadge from '@/components/admin/businesses/business-status-badge';
import ChangeOwnerDialog from '@/components/admin/businesses/change-owner-dialog';
import SmsCreditsCard from '@/components/admin/businesses/sms-credits-card';
import SubscriptionCard from '@/components/admin/businesses/subscription-card';
import type {
    BusinessDetails,
    BusinessInvitation,
    BusinessSmsCredits,
    BusinessSubscription,
} from '@/components/admin/businesses/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';
import {
    edit as businessesEdit,
    index as businessesIndex,
} from '@/routes/admin/businesses';
import {
    resend as resendInvitation,
    revoke as revokeInvitation,
} from '@/routes/admin/businesses/invitations';

interface Props {
    business: BusinessDetails;
    invitations: BusinessInvitation[];
    application: BusinessApplication | null;
    subscription: BusinessSubscription | null;
    smsCredits: BusinessSmsCredits;
}

function invitationState(invitation: BusinessInvitation): string {
    if (invitation.accepted_at) {
        return 'Accepted';
    }

    if (invitation.revoked_at) {
        return 'Revoked';
    }

    return invitation.is_pending ? 'Pending' : 'Expired';
}

export default function ShowBusiness({
    business,
    invitations,
    application,
    subscription,
    smsCredits,
}: Props) {
    const openInvitations = invitations.filter(
        (invitation) => !invitation.accepted_at && !invitation.revoked_at,
    );

    const location = [
        business.address,
        business.city,
        business.region,
        business.country,
    ]
        .filter(Boolean)
        .join(', ');

    return (
        <>
            <Head title={business.name} />

            <div className="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6 p-4">
                <Card size="sm">
                    {business.cover_url && (
                        <img
                            src={business.cover_url}
                            alt=""
                            className="h-28 w-full object-cover sm:h-36"
                        />
                    )}

                    <div className="flex flex-wrap items-end justify-between gap-4 px-5">
                        <div className="flex min-w-0 items-end gap-4">
                            {business.logo_url && (
                                <img
                                    src={business.logo_url}
                                    alt=""
                                    className={cn(
                                        'size-16 shrink-0 rounded-lg border bg-background object-contain p-1 shadow-sm',
                                        business.cover_url && '-mt-12',
                                    )}
                                />
                            )}
                            <div className="min-w-0">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h1 className="truncate text-xl font-semibold tracking-tight">
                                        {business.name}
                                    </h1>
                                    <BusinessStatusBadge
                                        status={business.status}
                                    />
                                </div>
                                {business.type && (
                                    <p className="text-sm text-muted-foreground">
                                        {business.type}
                                    </p>
                                )}
                            </div>
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" size="sm" asChild>
                                <Link href={businessesEdit(business.slug)}>
                                    <Pencil className="mr-2 size-4" />
                                    Edit details
                                </Link>
                            </Button>

                            {business.is_pending && (
                                <ChangeOwnerDialog businessSlug={business.slug}>
                                    <Button variant="outline" size="sm">
                                        <UserRoundPen className="mr-2 size-4" />
                                        Change owner
                                    </Button>
                                </ChangeOwnerDialog>
                            )}
                        </div>
                    </div>
                </Card>

                <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="grid gap-4">
                        {subscription && (
                            <SubscriptionCard
                                businessSlug={business.slug}
                                subscription={subscription}
                            />
                        )}

                        <SmsCreditsCard
                            businessSlug={business.slug}
                            smsCredits={smsCredits}
                        />

                        {application && (
                            <ApplicationReviewCard
                                businessSlug={business.slug}
                                storeUrl={business.store_url}
                                description={business.description}
                                application={application}
                            />
                        )}

                        <Card size="sm">
                            <CardHeader>
                                <CardTitle>Invitations</CardTitle>
                                <CardDescription>
                                    Links expire after 7 days. Resending issues
                                    a new link and disables the old one.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {invitations.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        No invitations.
                                    </p>
                                ) : (
                                    <ul className="divide-y border-y">
                                        {invitations.map((invitation) => (
                                            <li
                                                key={invitation.id}
                                                className="flex flex-wrap items-center justify-between gap-3 py-2.5"
                                            >
                                                <div className="flex min-w-0 items-center gap-3">
                                                    <Mail className="size-4 shrink-0 text-muted-foreground" />
                                                    <div className="min-w-0 text-sm">
                                                        <p className="truncate font-medium">
                                                            {invitation.name ??
                                                                invitation.phone}
                                                        </p>
                                                        <p className="truncate text-muted-foreground">
                                                            {invitation.phone}
                                                            {invitation.email &&
                                                                ` · ${invitation.email}`}{' '}
                                                            · {invitation.role}
                                                            {invitation.inviter &&
                                                                ` · by ${invitation.inviter}`}
                                                        </p>
                                                    </div>
                                                    <Badge
                                                        variant={
                                                            invitation.is_pending
                                                                ? 'secondary'
                                                                : 'outline'
                                                        }
                                                    >
                                                        {invitationState(
                                                            invitation,
                                                        )}
                                                    </Badge>
                                                </div>

                                                {openInvitations.includes(
                                                    invitation,
                                                ) && (
                                                    <div className="flex gap-1">
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            asChild
                                                        >
                                                            <Link
                                                                href={resendInvitation(
                                                                    [
                                                                        business.slug,
                                                                        invitation.id,
                                                                    ],
                                                                )}
                                                                as="button"
                                                                preserveScroll
                                                            >
                                                                <RotateCw className="mr-1 size-3.5" />
                                                                Resend
                                                            </Link>
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            asChild
                                                        >
                                                            <Link
                                                                href={revokeInvitation(
                                                                    [
                                                                        business.slug,
                                                                        invitation.id,
                                                                    ],
                                                                )}
                                                                as="button"
                                                                preserveScroll
                                                                onBefore={() =>
                                                                    confirm(
                                                                        'Revoke this invitation? The link will stop working.',
                                                                    )
                                                                }
                                                            >
                                                                <X className="mr-1 size-3.5" />
                                                                Revoke
                                                            </Link>
                                                        </Button>
                                                    </div>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    <aside className="grid gap-4">
                        <Card size="sm">
                            <CardHeader>
                                <CardTitle>Details</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-2.5 text-sm">
                                    <Detail
                                        label="Email"
                                        value={business.email}
                                    />
                                    <Detail
                                        label="Phone"
                                        value={business.phone}
                                    />
                                    <Detail label="Location" value={location} />
                                    <Detail
                                        label="Currency"
                                        value={business.currency}
                                    />
                                    <Detail
                                        label="Created"
                                        value={new Date(
                                            business.created_at,
                                        ).toLocaleDateString()}
                                    />
                                </dl>
                            </CardContent>
                        </Card>

                        <Card size="sm">
                            <CardHeader>
                                <CardTitle>Members</CardTitle>
                                <CardDescription>
                                    {business.members.length === 0
                                        ? 'Nobody has joined yet.'
                                        : `${business.members.length} joined`}
                                </CardDescription>
                            </CardHeader>
                            {business.members.length > 0 && (
                                <CardContent>
                                    <ul className="divide-y border-y">
                                        {business.members.map((member) => (
                                            <li
                                                key={member.id}
                                                className="py-2 text-sm"
                                            >
                                                <p className="truncate font-medium">
                                                    {member.name}
                                                </p>
                                                <p className="truncate text-muted-foreground">
                                                    {member.email ??
                                                        member.phone}
                                                </p>
                                            </li>
                                        ))}
                                    </ul>
                                </CardContent>
                            )}
                        </Card>
                    </aside>
                </div>
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value: string | null }) {
    return (
        <div className="grid grid-cols-[5rem_minmax(0,1fr)] gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="break-words">{value || '—'}</dd>
        </div>
    );
}

ShowBusiness.layout = {
    breadcrumbs: [{ title: 'Businesses', href: businessesIndex() }],
};
