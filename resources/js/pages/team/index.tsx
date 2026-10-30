import { Head, Link, router } from '@inertiajs/react';
import { Mail, RotateCw, UserPlus, UserMinus, X } from 'lucide-react';
import Heading from '@/components/heading';
import { MobileFab } from '@/components/mobile/mobile-fab';
import InviteMemberDialog from '@/components/team/invite-member-dialog';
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
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { useCan } from '@/lib/can';
import { roleLabel } from '@/lib/roles';
import {
    destroy as revokeInvitation,
    resend as resendInvitation,
} from '@/routes/team/invitations';
import {
    destroy as removeMember,
    index as membersIndex,
    update as updateMember,
} from '@/routes/team/members';

type Member = {
    id: string;
    name: string;
    email: string | null;
    phone: string;
    roles: string[];
    is_you: boolean;
    joined_at: string | null;
    can_update: boolean;
    can_remove: boolean;
};

type PendingInvitation = {
    id: string;
    name: string | null;
    email: string | null;
    phone: string;
    role: string;
    expires_at: string;
    is_expired: boolean;
};

interface Props {
    business: { id: string; name: string };
    members: Member[];
    invitations: PendingInvitation[];
    assignableRoles: string[];
}

export default function TeamIndex({
    business,
    members,
    invitations,
    assignableRoles,
}: Props) {
    const can = useCan();

    const changeRole = (member: Member, role: string) => {
        router.put(
            updateMember.url(member.id),
            { role },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Team" />

            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 md:gap-6">
                {/* On phones the top bar carries the title and the floating button the action. */}
                <div className="hidden flex-wrap items-start justify-between gap-4 md:flex">
                    <Heading
                        title="Team"
                        description={`People who can work in ${business.name}.`}
                    />

                    {can('members:invite') && (
                        <InviteMemberDialog assignableRoles={assignableRoles}>
                            <Button>
                                <UserPlus className="mr-2 size-4" />
                                Invite member
                            </Button>
                        </InviteMemberDialog>
                    )}
                </div>

                <Card className="max-sm:[--card-spacing:--spacing(4)]">
                    <CardHeader>
                        <CardTitle>Members</CardTitle>
                        <CardDescription>
                            {members.length}{' '}
                            {members.length === 1 ? 'member' : 'members'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3">
                        {members.map((member) => (
                            <div
                                key={member.id}
                                className="grid grid-cols-[1fr_auto] items-center gap-3 rounded-lg border p-3 sm:flex sm:flex-wrap sm:justify-between"
                            >
                                <div className="min-w-0 text-sm">
                                    <p className="truncate font-medium">
                                        {member.name}
                                        {member.is_you && (
                                            <span className="font-normal text-muted-foreground">
                                                {' '}
                                                (you)
                                            </span>
                                        )}
                                    </p>
                                    <p className="truncate text-muted-foreground">
                                        {member.email ?? member.phone}
                                    </p>
                                </div>

                                {/* Phones: Remove sits top-right, the role gets its own full-width line. */}
                                <div className="contents sm:flex sm:items-center sm:gap-2">
                                    {member.can_update ? (
                                        <NativeSelect
                                            size="sm"
                                            className="order-last col-span-2 w-full sm:order-none sm:w-fit"
                                            aria-label={`Role for ${member.name}`}
                                            value={member.roles[0] ?? ''}
                                            onChange={(event) =>
                                                changeRole(
                                                    member,
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            {assignableRoles.map((role) => (
                                                <NativeSelectOption
                                                    key={role}
                                                    value={role}
                                                >
                                                    {roleLabel(role)}
                                                </NativeSelectOption>
                                            ))}
                                        </NativeSelect>
                                    ) : (
                                        <span className="order-last col-span-2 flex flex-wrap gap-1 sm:order-none">
                                            {member.roles.map((role) => (
                                                <Badge
                                                    key={role}
                                                    variant="secondary"
                                                >
                                                    {roleLabel(role)}
                                                </Badge>
                                            ))}
                                        </span>
                                    )}

                                    {member.can_remove && (
                                        <Button
                                            variant="ghost"
                                            size="icon-xs"
                                            title="Remove"
                                            aria-label={`Remove ${member.name}`}
                                            className="max-sm:size-9"
                                            asChild
                                        >
                                            <Link
                                                href={removeMember(member.id)}
                                                as="button"
                                                preserveScroll
                                                onBefore={() =>
                                                    confirm(
                                                        `Remove ${member.name} from ${business.name}?`,
                                                    )
                                                }
                                            >
                                                <UserMinus className="size-4 text-destructive" />
                                            </Link>
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                {invitations.length > 0 && (
                    <Card className="max-sm:[--card-spacing:--spacing(4)]">
                        <CardHeader>
                            <CardTitle>Pending invitations</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            {invitations.map((invitation) => (
                                <div
                                    key={invitation.id}
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
                                >
                                    <div className="flex min-w-0 items-center gap-3 text-sm">
                                        <Mail className="size-4 shrink-0 text-muted-foreground" />
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {invitation.name ??
                                                    invitation.phone}
                                            </p>
                                            <p className="truncate text-muted-foreground">
                                                {invitation.phone}
                                                {invitation.email &&
                                                    ` · ${invitation.email}`}{' '}
                                                · {roleLabel(invitation.role)}
                                            </p>
                                        </div>
                                        {invitation.is_expired && (
                                            <Badge variant="outline">
                                                Expired
                                            </Badge>
                                        )}
                                    </div>

                                    {can('members:invite') && (
                                        <div className="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={resendInvitation(
                                                        invitation.id,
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
                                                        invitation.id,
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
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {can('members:invite') && (
                    <InviteMemberDialog assignableRoles={assignableRoles}>
                        <MobileFab icon={UserPlus} label="Invite" />
                    </InviteMemberDialog>
                )}
            </div>
        </>
    );
}

TeamIndex.layout = {
    breadcrumbs: [{ title: 'Team', href: membersIndex() }],
};
