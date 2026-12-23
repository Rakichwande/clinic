import type { Auth } from '@/types/auth';
import type { RoomSummary } from '@/types/room';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            rooms: RoomSummary[];
            currentRoom: RoomSummary | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
