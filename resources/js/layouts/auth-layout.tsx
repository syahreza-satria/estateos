import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card, FlashMessages } from '@/components/ui';

export default function AuthLayout({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <>
            <Head title={title} />
            <main className="flex min-h-screen items-center justify-center bg-stone-100 p-4">
                <div className="w-full max-w-sm space-y-4">
                    <p className="text-center text-2xl font-semibold tracking-tight text-emerald-900">
                        EstateOS
                    </p>
                    <FlashMessages />
                    <Card>
                        <h1 className="text-xl font-semibold text-stone-900">
                            {title}
                        </h1>
                        {description && (
                            <p className="mt-1 text-sm text-stone-600">
                                {description}
                            </p>
                        )}
                        <div className="mt-5">{children}</div>
                    </Card>
                </div>
            </main>
        </>
    );
}
