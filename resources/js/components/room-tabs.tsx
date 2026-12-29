import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { index as setupIndex } from '@/routes/setup';

export type StationRoom = {
    id: string;
    name: string;
    patients: number;
};

export function ManageRoomsButton({ type }: { type: string }) {
    return (
        <Button variant="outline" asChild>
            <Link href={setupIndex({ query: { tab: 'rooms', type } })}>
                Manage rooms
            </Link>
        </Button>
    );
}

export function RoomTabs({
    label,
    rooms,
    selectedRoomId,
    href,
    allCount,
}: {
    label: string;
    rooms: StationRoom[];
    selectedRoomId: string | null;
    href: (roomId: string | null) => React.ComponentProps<typeof Link>['href'];
    /** When "All rooms" also lists patients who are in no room. */
    allCount?: number;
}) {
    const tabs = [
        {
            id: null,
            name: 'All rooms',
            patients:
                allCount ?? rooms.reduce((sum, room) => sum + room.patients, 0),
        },
        ...rooms,
    ];

    return (
        <nav aria-label={label} className="flex flex-wrap gap-2">
            {tabs.map((tab) => (
                <Button
                    key={tab.id ?? 'all'}
                    asChild
                    size="sm"
                    variant={tab.id === selectedRoomId ? 'default' : 'outline'}
                >
                    <Link
                        href={href(tab.id)}
                        aria-current={
                            tab.id === selectedRoomId ? 'page' : undefined
                        }
                    >
                        {tab.name} ({tab.patients})
                    </Link>
                </Button>
            ))}
        </nav>
    );
}
