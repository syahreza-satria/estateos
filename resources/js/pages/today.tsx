import { Link } from '@inertiajs/react';
import { Badge, Card, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/dates';
import type { StatusValue } from '@/lib/reservation';
import { statusLabel, statusTone } from '@/lib/reservation';
import reservations from '@/routes/reservations';

type Row = {
    reservation_id: number;
    room: string;
    guest: string;
    phone: string | null;
    status: StatusValue;
    check_in: string;
    check_out: string;
};

function List({
    title,
    empty,
    rows,
}: {
    title: string;
    empty: string;
    rows: Row[];
}) {
    return (
        <section aria-label={title} className="space-y-3">
            <h2 className="text-lg font-semibold">
                {title} ({rows.length})
            </h2>
            {rows.length === 0 ? (
                <Card>
                    <p className="text-stone-600">{empty}</p>
                </Card>
            ) : (
                <ul className="space-y-2">
                    {rows.map((r) => (
                        <li key={`${r.reservation_id}-${r.room}`}>
                            <Link
                                href={reservations.show(r.reservation_id)}
                                className="flex items-center gap-3 rounded-xl border border-stone-200 bg-white p-4 shadow-xs hover:border-emerald-700"
                            >
                                <span className="flex size-12 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-lg font-semibold">
                                    {r.room}
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate font-medium">
                                        {r.guest}
                                    </span>
                                    <span className="block truncate text-sm text-stone-600">
                                        {r.phone ?? 'Tanpa nomor HP'} · #
                                        {r.reservation_id}
                                    </span>
                                </span>
                                <Badge tone={statusTone[r.status]}>
                                    {statusLabel[r.status]}
                                </Badge>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

export default function Today({
    today,
    checkIns,
    checkOuts,
}: {
    today: string;
    checkIns: Row[];
    checkOuts: Row[];
}) {
    return (
        <AppLayout title="Hari ini">
            <PageHeader title="Hari ini" description={formatDate(today)} />
            <div className="grid gap-6 lg:grid-cols-2">
                <List
                    title="Check-in hari ini"
                    empty="Tidak ada tamu yang dijadwalkan check-in."
                    rows={checkIns}
                />
                <List
                    title="Check-out hari ini"
                    empty="Tidak ada tamu yang dijadwalkan check-out."
                    rows={checkOuts}
                />
            </div>
        </AppLayout>
    );
}
