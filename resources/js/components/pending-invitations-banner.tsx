import { Link, usePage } from "@inertiajs/react";
import { MailOpen } from "lucide-react";
import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { accept } from "@/routes/invitations/pending";

type PendingInvitation = {
    id: string;
    business: string;
    role: string;
};

export default function PendingInvitationsBanner() {
    const { pendingInvitations } = usePage<{
        pendingInvitations: PendingInvitation[];
    }>().props;

    if (!pendingInvitations?.length) {
        return null;
    }

    return (
        <div className="grid gap-2">
            {pendingInvitations.map((invitation) => (
                <Alert key={invitation.id}>
                    <MailOpen />
                    <AlertTitle>
                        You've been invited to {invitation.business}
                    </AlertTitle>
                    <AlertDescription className="flex flex-wrap items-center justify-between gap-2">
                        <span>Join as {invitation.role}.</span>
                        <Button size="sm" asChild>
                            <Link href={accept(invitation.id)} as="button">
                                Accept
                            </Link>
                        </Button>
                    </AlertDescription>
                </Alert>
            ))}
        </div>
    );
}
