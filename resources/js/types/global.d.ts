import type { Auth, Flash, PropertyOption } from '@/types';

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
            [key: string]: unknown;
        };
    }
}
