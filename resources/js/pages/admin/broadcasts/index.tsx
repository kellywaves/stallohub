import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import BroadcastList from '@/components/broadcasts/broadcast-list';
import type { BroadcastListItem } from '@/components/broadcasts/types';
import Heading from '@/components/heading';
import type { Paginated } from '@/components/payments/types';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/admin/broadcasts';

export default function AdminBroadcastsIndex({
    broadcasts,
}: {
    broadcasts: Paginated<BroadcastListItem>;
}) {
    return (
        <>
            <Head title="Broadcasts" />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Broadcasts"
                        description="Text businesses from StalloHub. These don't use credits."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus className="mr-2 size-4" />
                            New broadcast
                        </Link>
                    </Button>
                </div>

                <BroadcastList
                    broadcasts={broadcasts}
                    href={(id) => show.url(id)}
                    showCredits={false}
                />
            </div>
        </>
    );
}

AdminBroadcastsIndex.layout = {
    breadcrumbs: [{ title: 'Broadcasts', href: index() }],
};
