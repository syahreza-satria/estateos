import { Head } from '@inertiajs/react';
import { Rise } from '@/components/motion';
import type { ReactNode } from 'react';
import { Brand } from '@/components/brand';
import { Card } from '@/components/ui';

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
            <main className="flex min-h-screen items-center justify-center p-4">
                <div className="w-full max-w-sm space-y-5">
                    <div className="flex justify-center">
                        <Brand name="EstateOS" />
                    </div>
                    <Rise className="w-full">
                        <Card className="p-6 sm:p-8">
                            <h1 className="text-2xl font-medium tracking-[-0.02em]">
                                {title}
                            </h1>
                            {description && (
                                <p className="mt-1 text-sm text-ink-soft">
                                    {description}
                                </p>
                            )}
                            <div className="mt-6">{children}</div>
                        </Card>
                    </Rise>
                </div>
            </main>
        </>
    );
}
