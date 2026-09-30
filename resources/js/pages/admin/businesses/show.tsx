import { Head, Link } from '@inertiajs/react';
import { Mail, Pencil, RotateCw, UserRoundPen, X } from 'lucide-react';
import ApplicationReviewCard from '@/components/admin/businesses/application-review-card';
import type { BusinessApplication } from '@/components/admin/businesses/application-review-card';
import BusinessStatusBadge from '@/components/admin/businesses/business-status-badge';
import ChangeOwnerDialog from '@/components/admin/businesses/change-owner-dialog';
import type {
    BusinessDetails,
    BusinessInvitation,
} from '@/components/admin/businesses/types';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
}: Props) {
    const openInvitations = invitations.filter(
        (invitation) => !invitation.accepted_at && !invitation.revoked_at,
    );

    return (
        <>
            <Head title={business.name} />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                {business.cover_url && (
                    <img
                        src={business.cover_url}
                        alt=""
                        className="aspect-[3/1] w-full max-w-4xl rounded-xl border object-cover"
                    />
                )}

                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        {business.logo_url && (
                            <img
                                src={business.logo_url}
                                alt=""
                                className="size-12 shrink-0 rounded-lg border object-contain"
                            />
                        )}
                        <Heading
                            title={business.name}
                            description={business.type ?? undefined}
                        />
                        <BusinessStatusBadge status={business.status} />
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={businessesEdit(business.slug)}>
                                <Pencil className="mr-2 size-4" />
                                Edit details
                            </Link>
                        </Button>

                        {business.is_pending && (
                            <ChangeOwnerDialog businessSlug={business.slug}>
                                <Button variant="outline">
                                    <UserRoundPen className="mr-2 size-4" />
                                    Change owner
                                </Button>
                            </ChangeOwnerDialog>
                        )}
                    </div>
                </div>

                {application && (
                    <ApplicationReviewCard
                        businessSlug={business.slug}
                        storeUrl={business.store_url}
                        description={business.description}
                        application={application}
                    />
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Details</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid gap-2 text-sm">
                                <Detail label="Email" value={business.email} />
                                <Detail label="Phone" value={business.phone} />
                                <Detail
                                    label="Location"
                                    value={[
                                        business.address,
                                        business.city,
                                        business.region,
                                        business.country,
                                    ]
                                        .filter(Boolean)
                                        .join(', ')}
                                />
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

                    <Card>
                        <CardHeader>
                            <CardTitle>Members</CardTitle>
                            <CardDescription>
                                {business.members.length === 0
                                    ? 'Nobody has joined yet.'
                                    : `${business.members.length} joined`}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-2">
                            {business.members.map((member) => (
                                <div key={member.id} className="text-sm">
                                    <p className="font-medium">{member.name}</p>
                                    <p className="text-muted-foreground">
                                        {member.email}
                                    </p>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Invitations</CardTitle>
                        <CardDescription>
                            Links expire after 7 days. Resending issues a new
                            link and disables the old one.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3">
                        {invitations.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                No invitations.
                            </p>
                        )}

                        {invitations.map((invitation) => (
                            <div
                                key={invitation.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
                            >
                                <div className="flex min-w-0 items-center gap-3">
                                    <Mail className="size-4 shrink-0 text-muted-foreground" />
                                    <div className="min-w-0 text-sm">
                                        <p className="truncate font-medium">
                                            {invitation.name ??
                                                invitation.email}
                                        </p>
                                        <p className="truncate text-muted-foreground">
                                            {invitation.email} ·{' '}
                                            {invitation.role}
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
                                        {invitationState(invitation)}
                                    </Badge>
                                </div>

                                {openInvitations.includes(invitation) && (
                                    <div className="flex gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link
                                                href={resendInvitation([
                                                    business.slug,
                                                    invitation.id,
                                                ])}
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
                                                href={revokeInvitation([
                                                    business.slug,
                                                    invitation.id,
                                                ])}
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
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value: string | null }) {
    return (
        <div className="grid grid-cols-3 gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="col-span-2 break-words">{value || '—'}</dd>
        </div>
    );
}

ShowBusiness.layout = {
    breadcrumbs: [{ title: 'Businesses', href: businessesIndex() }],
};
