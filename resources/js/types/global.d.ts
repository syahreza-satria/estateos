import type { Source } from '@/lib/reservation';
import type { Auth, Flash, PropertyOption } from '@/types';

type Desk = {
    today: string;
    sources: Source[];
    shift_open: boolean;
    drawer: number | null;
    check_ins: number;
    check_outs: number;
    empty_rooms: number;
};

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
            properties: PropertyOption[];
            currentProperty: { id: number; name: string } | null;
            flash: Flash;
            desk: Desk | null;
            [key: string]: unknown;
        };
    }
}
