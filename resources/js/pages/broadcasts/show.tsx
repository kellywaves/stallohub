import { Head, setLayoutProps } from '@inertiajs/react';
import BroadcastDetails from '@/components/broadcasts/broadcast-details';
import type { BroadcastPageProps } from '@/components/broadcasts/types';
import Heading from '@/components/heading';
import { cancel, index, show } from '@/routes/broadcasts';

export default function ShowBroadcast(props: BroadcastPageProps) {
    const { broadcast } = props;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Messages', href: index() },
            { title: 'Message', href: show(broadcast.id) },
        ],
    });

    return (
        <>
            <Head title="Message" />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <Heading
                    title="Message"
                    description={`${broadcast.recipients_count.toLocaleString()} recipients`}
                />

                <BroadcastDetails
                    {...props}
                    showUrl={(query) => show.url(broadcast.id, { query })}
                    cancelForm={cancel.form(broadcast.id)}
                    showCredits
                />
            </div>
        </>
    );
}
