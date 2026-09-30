import { List, Map as MapIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';

export type MobileView = 'list' | 'map';

/** Floating button that switches between the list and the map on small screens. */
export default function MapListToggle({
    view,
    onToggle,
}: {
    view: MobileView;
    onToggle: () => void;
}) {
    return (
        <Button
            className="absolute bottom-6 left-1/2 z-10 -translate-x-1/2 rounded-full shadow-lg lg:hidden"
            onClick={onToggle}
        >
            {view === 'list' ? (
                <>
                    <MapIcon className="mr-2 size-4" />
                    Map
                </>
            ) : (
                <>
                    <List className="mr-2 size-4" />
                    List
                </>
            )}
        </Button>
    );
}
