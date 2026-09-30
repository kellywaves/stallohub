import { Head } from "@inertiajs/react";
import TextLink from "@/components/text-link";
import { home } from "@/routes";

type Props = {
    message: string;
};

export default function InvalidInvitation({ message }: Props) {
    return (
        <>
            <Head title="Invitation unavailable" />

            <div className="grid gap-4 text-center text-sm">
                <p className="text-muted-foreground">{message}</p>
                <TextLink href={home()}>Go to homepage</TextLink>
            </div>
        </>
    );
}

InvalidInvitation.layout = {
    title: "Invitation unavailable",
    description: "",
};
