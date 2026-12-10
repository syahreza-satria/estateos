import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Pagination } from '@/components/pagination';
import type { Paginator } from '@/components/pagination';
import { Button, Empty, Input, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/dates';
import guestRoutes from '@/routes/guests';

type Guest = {
    id: number;
    name: string;
    phone: string | null;
    reservations: number;
    last_check_in: string | null;
};

export default function GuestIndex({
    filters,
    guests,
}: {
    filters: { q: string };
    guests: Paginator<Guest>;
}) {
    const [q, setQ] = useState(filters.q);

    const search = (e: FormEvent) => {
        e.preventDefault();
        router.get(guestRoutes.index.url(), { q: q || undefined });
    };

    return (
        <AppLayout title="Tamu">
            <PageHeader
                title="Tamu"
                description="Cari berdasarkan nama atau nomor HP."
            />
            <form
                onSubmit={search}
                role="search"
                className="flex max-w-md gap-2"
            >
                <Input
                    type="search"
                    aria-label="Cari tamu"
                    placeholder="Nama atau nomor HP"
                    autoFocus
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                />
                <Button type="submit">Cari</Button>
            </form>

            <div className="overflow-hidden rounded-2xl border border-line bg-white">
                {guests.data.length === 0 ? (
                    <Empty>Tidak ada tamu yang cocok.</Empty>
                ) : (
                    <ul className="divide-y divide-line-soft">
                        {guests.data.map((g) => (
                            <li key={g.id}>
                                <Link
                                    href={guestRoutes.show(g.id)}
                                    className="flex flex-wrap items-center justify-between gap-x-4 px-4 py-3 text-sm hover:bg-surface sm:px-5"
                                >
                                    <span>
                                        <span className="block font-semibold">
                                            {g.name}
                                        </span>
                                        <span className="text-ink-faint">
                                            {g.phone ?? 'Tanpa nomor HP'}
                                        </span>
                                    </span>
                                    <span className="text-ink-soft">
                                        {g.reservations} reservasi
                                        {g.last_check_in &&
                                            ` · terakhir ${formatDate(g.last_check_in)}`}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
            <Pagination page={guests} />
        </AppLayout>
    );
}
