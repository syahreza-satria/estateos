import { Link } from '@inertiajs/react';
import { Badge, Empty, PageHeader, Panel } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/dates';
import type { StatusValue } from '@/lib/reservation';
import { statusBlock, statusLabel, statusTone } from '@/lib/reservation';
import { cn } from '@/lib/utils';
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
    id,
    title,
    empty,
    rows,
}: {
    id: string;
    title: string;
    empty: string;
    rows: Row[];
}) {
    return (
        <Panel id={id} title={`${title} (${rows.length})`}>
            {rows.length === 0 ? (
                <Empty>{empty}</Empty>
            ) : (
                <ul className="divide-y divide-line-soft">
                    {rows.map((r) => (
                        <li key={`${r.reservation_id}-${r.room}`}>
                            <Link
                                href={reservations.show(r.reservation_id)}
                                className="flex items-center gap-4 px-4 py-3 hover:bg-surface sm:px-5"
                            >
                                <span
                                    className={cn(
                                        'flex size-12 shrink-0 -rotate-2 items-center justify-center rounded-[5px] text-base font-semibold shadow-note',
                                        statusBlock[r.status],
                                    )}
                                >
                                    {r.room}
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate font-semibold">
                                        {r.guest}
                                    </span>
                                    <span className="block truncate text-sm text-ink-faint">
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
        </Panel>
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
            <div className="grid items-start gap-5 xl:grid-cols-2">
                <List
                    id="masuk"
                    title="Check-in hari ini"
                    empty="Tidak ada tamu yang dijadwalkan check-in."
                    rows={checkIns}
                />
                <List
                    id="keluar"
                    title="Check-out hari ini"
                    empty="Tidak ada tamu yang dijadwalkan check-out."
                    rows={checkOuts}
                />
            </div>
        </AppLayout>
    );
}
