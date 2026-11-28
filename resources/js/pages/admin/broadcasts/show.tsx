import { Head, setLayoutProps } from '@inertiajs/react';
import BroadcastDetails from '@/components/broadcasts/broadcast-details';
import type { BroadcastPageProps } from '@/components/broadcasts/types';
import Heading from '@/components/heading';
import { cancel, index, show } from '@/routes/admin/broadcasts';

export default function AdminShowBroadcast(props: BroadcastPageProps) {
    const { broadcast } = props;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Broadcasts', href: index() },
            { title: 'Broadcast', href: show(broadcast.id) },
        ],
    });

    return (
        <>
            <Head title="Broadcast" />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <Heading
                    title="Broadcast"
                    description={`${broadcast.recipients_count.toLocaleString()} businesses`}
                />

                <BroadcastDetails
                    {...props}
                    showUrl={(query) => show.url(broadcast.id, { query })}
                    cancelForm={cancel.form(broadcast.id)}
                    showCredits={false}
                />
            </div>
        </>
    );
}
