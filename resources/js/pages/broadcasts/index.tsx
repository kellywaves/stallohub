import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import BroadcastList from '@/components/broadcasts/broadcast-list';
import type { BroadcastListItem } from '@/components/broadcasts/types';
import Heading from '@/components/heading';
import type { Paginated } from '@/components/payments/types';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { create, index, show } from '@/routes/broadcasts';

interface Props {
    broadcasts: Paginated<BroadcastListItem>;
    credits: number;
}

export default function BroadcastsIndex({ broadcasts, credits }: Props) {
    const can = useCan();

    return (
        <>
            <Head title="Messages" />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Messages"
                        description={`Text your customers in bulk. ${credits.toLocaleString()} SMS credits left.`}
                    />
                    {can('broadcasts:send') && (
                        <Button asChild>
                            <Link href={create()}>
                                <Plus className="mr-2 size-4" />
                                New message
                            </Link>
                        </Button>
                    )}
                </div>

                <BroadcastList
                    broadcasts={broadcasts}
                    href={(id) => show.url(id)}
                    showCredits
                />
            </div>
        </>
    );
}

BroadcastsIndex.layout = {
    breadcrumbs: [{ title: 'Messages', href: index() }],
};
