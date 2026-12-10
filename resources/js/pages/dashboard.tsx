import { Link } from '@inertiajs/react';
import { Badge, Card, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/dates';
import { rupiah } from '@/lib/format';
import reports from '@/routes/reports';
import reservations from '@/routes/reservations';
import shifts from '@/routes/shifts';

type Progress = { done: number; total: number };
type Figures = {
    occupancy: number;
    sold: number;
    available: number;
    occupied: number;
    empty: number;
    repair: number;
    check_ins: Progress;
    check_outs: Progress;
    revenue: number;
    received: number;
    drawer: number;
    unconfirmed: number;
    undeposited: number;
};
type PropertyRow = Figures & {
    id: number;
    name: string;
    shift_open: boolean;
};

const percent = (value: number) => `${value.toLocaleString('id-ID')}%`;

export default function Dashboard({
    date,
    total,
    properties,
    pending,
}: {
    date: string;
    total: Figures;
    properties: PropertyRow[];
    pending: { reservations: number; cash: number };
}) {
    return (
        <AppLayout title="Beranda">
            <PageHeader
                title="Hari ini"
                description={`${formatDate(date)} · semua properti`}
                actions={
                    <Link
                        href={reports.index()}
                        className="inline-flex min-h-11 items-center rounded-lg border border-stone-300 bg-white px-4 text-sm font-medium hover:bg-stone-50"
                    >
                        Laporan
                    </Link>
                }
            />

            {(pending.reservations > 0 || pending.cash > 0) && (
                <Card className="border-amber-400 bg-amber-50">
                    <h2 className="font-semibold text-amber-950">
                        Menunggu tindakan Anda
                    </h2>
                    <div className="mt-1 flex flex-wrap gap-x-5 text-sm text-amber-950">
                        {pending.reservations > 0 && (
                            <Link
                                href={reservations.index()}
                                className="inline-flex min-h-11 items-center underline"
                            >
                                {pending.reservations} reservasi perlu
                                persetujuan
                            </Link>
                        )}
                        {pending.cash > 0 && (
                            <Link
                                href={shifts.index()}
                                className="inline-flex min-h-11 items-center underline"
                            >
                                {pending.cash} setoran/void kas
                            </Link>
                        )}
                    </div>
                </Card>
            )}

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-3">
                <Stat
                    label="Okupansi malam ini"
                    value={percent(total.occupancy)}
                    hint={`${total.sold} dari ${total.available} kamar terjual`}
                />
                <Stat
                    label="Kamar terisi / kosong"
                    value={`${total.occupied} / ${total.empty}`}
                    hint={
                        total.repair > 0
                            ? `${total.repair} perbaikan`
                            : 'Tidak ada perbaikan'
                    }
                />
                <Stat
                    label="Check-in / check-out"
                    value={`${total.check_ins.done}/${total.check_ins.total} · ${total.check_outs.done}/${total.check_outs.total}`}
                    hint="Selesai / dijadwalkan"
                />
                <Stat
                    label="Pendapatan hari ini"
                    value={rupiah(total.revenue)}
                    hint="Nilai menginap malam ini"
                />
                <Stat
                    label="Uang diterima hari ini"
                    value={rupiah(total.received)}
                    hint="Semua metode"
                />
                <Stat
                    label="Tunai belum disetor"
                    value={rupiah(total.undeposited)}
                    hint={`Laci ${rupiah(total.drawer)} · belum diterima ${rupiah(total.unconfirmed)}`}
                />
            </div>

            <section aria-labelledby="per-properti" className="space-y-3">
                <h2 id="per-properti" className="text-lg font-semibold">
                    Per properti
                </h2>
                <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    {properties.map((p) => (
                        <Card key={p.id}>
                            <div className="flex items-start justify-between gap-2">
                                <h3 className="font-semibold">{p.name}</h3>
                                <Badge tone={p.shift_open ? 'green' : 'stone'}>
                                    {p.shift_open
                                        ? 'Shift buka'
                                        : 'Shift tutup'}
                                </Badge>
                            </div>
                            <p className="mt-2 text-2xl font-semibold">
                                {percent(p.occupancy)}
                            </p>
                            <div
                                className="mt-1 h-2 overflow-hidden rounded-full bg-stone-200"
                                aria-hidden="true"
                            >
                                <div
                                    className="h-full bg-emerald-700"
                                    style={{ width: `${p.occupancy}%` }}
                                />
                            </div>
                            <dl className="mt-3 space-y-1 text-sm">
                                <Line
                                    label="Terisi / kosong"
                                    value={`${p.occupied} / ${p.empty}`}
                                />
                                <Line
                                    label="Check-in"
                                    value={`${p.check_ins.done} dari ${p.check_ins.total}`}
                                />
                                <Line
                                    label="Check-out"
                                    value={`${p.check_outs.done} dari ${p.check_outs.total}`}
                                />
                                <Line
                                    label="Pendapatan"
                                    value={rupiah(p.revenue)}
                                />
                                <Line
                                    label="Uang diterima"
                                    value={rupiah(p.received)}
                                />
                                <Line
                                    label="Tunai belum disetor"
                                    value={rupiah(p.undeposited)}
                                />
                            </dl>
                        </Card>
                    ))}
                </div>
            </section>
        </AppLayout>
    );
}

function Stat({
    label,
    value,
    hint,
}: {
    label: string;
    value: string;
    hint: string;
}) {
    return (
        <Card className="min-w-0">
            <p className="text-sm text-stone-600">{label}</p>
            <p className="mt-1 text-xl font-semibold break-words sm:text-2xl">
                {value}
            </p>
            <p className="mt-1 text-xs text-stone-500">{hint}</p>
        </Card>
    );
}

function Line({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex justify-between gap-3">
            <dt className="text-stone-600">{label}</dt>
            <dd className="font-medium whitespace-nowrap">{value}</dd>
        </div>
    );
}
