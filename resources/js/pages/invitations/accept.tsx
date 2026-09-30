import { Form, Head } from "@inertiajs/react";
import type { InvitationSummary } from "@/components/admin/businesses/types";
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { accept } from "@/routes/invitations";

type Props = {
    token: string;
    invitation: InvitationSummary;
};

export default function AcceptInvitation({ token, invitation }: Props) {
    return (
        <>
            <Head title={`Join ${invitation.business}`} />

            <div className="grid gap-6 text-center">
                <p className="text-sm text-muted-foreground">
                    You've been invited to join{" "}
                    <strong className="text-foreground">
                        {invitation.business}
                    </strong>{" "}
                    as{" "}
                    <strong className="text-foreground">
                        {invitation.role}
                    </strong>
                    .
                </p>

                <Form {...accept.form(token)} disableWhileProcessing>
                    {({ processing }) => (
                        <Button type="submit" className="w-full">
                            {processing && <Spinner />}
                            Accept invitation
                        </Button>
                    )}
                </Form>
            </div>
        </>
    );
}

AcceptInvitation.layout = {
    title: "Accept invitation",
    description: "Join a business on your account",
};
