import { createInertiaApp } from '@inertiajs/react';
import { listenForMessages } from '@/lib/dialog';

const appName = import.meta.env.VITE_APP_NAME || 'EstateOS';

listenForMessages();

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#3552e6',
    },
});
