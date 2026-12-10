import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import {
    Button,
    Card,
    Field,
    Input,
    PageHeader,
    Select,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatShort } from '@/lib/dates';
import { rupiah } from '@/lib/format';
import reports from '@/routes/reports';
import reservations from '@/routes/reservations';
import shifts from '@/routes/shifts';

type Metrics = {
    available: number;
    sold: number;
    room: number;
    extra: number;
    discount: number;
    revenue: number;
    room_net: number;
    service: number;
    tax: number;
    received: number;
    expenses: number;
    occupancy: number;
    adr: number;
    revpar: number;
};
type Report = {
    from: string;
    to: string;
    properties: (Metrics & { property_id: number; name: string })[];
    total: Metrics;
    daily: (Metrics & { date: string })[];
    methods: Record<string, number>;
    voids: {
        at: string;
        property: string;
        kind: string;
        description: string;
        amount: number;
        reason: string | null;
        by: string | null;
    }[];
    receivables: {
        reservation_id: number;
        property: string;
        guest: string;
        amount: number;
        checked_out: string;
    }[];
    shift_differences: {
        shift_id: number;
        property: string;
        closed_at: string;
        by: string | null;
        difference: number;
        note: string | null;
    }[];
};

const percent = (value: number) => `${value.toLocaleString('id-ID')}%`;

export default function Reports({
    filters,
    options,
    today,
    report,
}: {
    filters: { property: number | null; from: string; to: string };
    options: { id: number; name: string }[];
    today: string;
    report: Report;
}) {
    const [property, setProperty] = useState(String(filters.property ?? ''));
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);

    const query = {
        property: filters.property ?? undefined,
        from: filters.from,
        to: filters.to,
    };

    const apply = (e: FormEvent) => {
        e.preventDefault();
        router.get(reports.index.url(), {
            property: property || undefined,
            from,
            to,
        });
    };

    const t = report.total;
    const exportClass =
        'inline-flex min-h-11 items-center rounded-lg border border-stone-300 bg-white px-4 text-sm font-medium hover:bg-stone-50';

    return (
        <AppLayout title="Laporan">
            <PageHeader
                title="Laporan"
                description={`${formatDate(report.from)} – ${formatDate(report.to)}`}
                actions={
                    <>
                        <a
                            className={exportClass}
                            href={reports.excel.url({ query })}
                        >
                            Excel
                        </a>
                        <a
                            className={exportClass}
                            href={reports.pdf.url({ query })}
                        >
                            PDF
                        </a>
                    </>
                }
            />

            <Card>
                <form
                    onSubmit={apply}
                    className="grid items-end gap-3 sm:grid-cols-4"
                >
                    <Field label="Properti" htmlFor="property">
                        <Select
                            id="property"
                            value={property}
                            onChange={(e) => setProperty(e.target.value)}
                        >
                            <option value="">Semua properti</option>
                            {options.map((o) => (
                                <option key={o.id} value={o.id}>
                                    {o.name}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field label="Dari" htmlFor="from">
                        <Input
                            id="from"
                            type="date"
                            required
                            max={today}
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                        />
                    </Field>
                    <Field label="Sampai" htmlFor="to">
                        <Input
                            id="to"
                            type="date"
                            required
                            min={from}
                            max={today}
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                        />
                    </Field>
                    <Button type="submit">Tampilkan</Button>
                </form>
            </Card>

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <Stat label="Pendapatan" value={rupiah(t.revenue)} />
                <Stat label="Uang diterima" value={rupiah(t.received)} />
                <Stat label="Pengeluaran" value={rupiah(t.expenses)} />
                <Stat label="Okupansi" value={percent(t.occupancy)} />
                <Stat label="ADR" value={rupiah(t.adr)} />
                <Stat label="RevPAR" value={rupiah(t.revpar)} />
                <Stat
                    label="Malam terjual"
                    value={`${t.sold} / ${t.available}`}
                />
                <Stat label="Diskon" value={rupiah(t.discount)} />
            </div>
            <p className="text-sm text-stone-600">
                Pendapatan = nilai menginap per malam (kamar {rupiah(t.room)} +
                tambahan {rupiah(t.extra)}, setelah diskon). ADR dan RevPAR
                memakai pendapatan kamar tanpa pajak dan service (
                {rupiah(t.room_net)}).
                {Object.keys(report.methods).length > 0 &&
                    ` Uang diterima per metode: ${Object.entries(report.methods)
                        .map(([m, v]) => `${m} ${rupiah(v)}`)
                        .join(' · ')}.`}
            </p>

            <Table
                title="Per properti"
                head={[
                    'Properti',
                    'Pendapatan',
                    'Uang diterima',
                    'Pengeluaran',
                    'Okupansi',
                    'ADR',
                    'RevPAR',
                ]}
                rows={report.properties.map((p) => ({
                    key: p.property_id,
                    cells: [
                        p.name,
                        rupiah(p.revenue),
                        rupiah(p.received),
                        rupiah(p.expenses),
                        percent(p.occupancy),
                        rupiah(p.adr),
                        rupiah(p.revpar),
                    ],
                }))}
            />

            <Table
                title="Harian"
                head={[
                    'Tanggal',
                    'Pendapatan',
                    'Uang diterima',
                    'Pengeluaran',
                    'Okupansi',
                    'ADR',
                    'RevPAR',
                ]}
                rows={report.daily.map((d) => ({
                    key: d.date,
                    cells: [
                        formatShort(d.date),
                        rupiah(d.revenue),
                        rupiah(d.received),
                        rupiah(d.expenses),
                        percent(d.occupancy),
                        rupiah(d.adr),
                        rupiah(d.revpar),
                    ],
                }))}
            />

            <Table
                title={`Void (${report.voids.length})`}
                head={[
                    'Waktu',
                    'Nominal',
                    'Jenis',
                    'Keterangan',
                    'Alasan',
                    'Properti',
                    'Oleh',
                ]}
                rows={report.voids.map((v, i) => ({
                    key: i,
                    cells: [
                        v.at,
                        rupiah(v.amount),
                        v.kind,
                        v.description,
                        v.reason,
                        v.property,
                        v.by,
                    ],
                }))}
            />

            <Table
                title="Piutang yang masih terbuka"
                head={['Reservasi', 'Sisa', 'Tamu', 'Properti', 'Check-out']}
                rows={report.receivables.map((r) => ({
                    key: r.reservation_id,
                    cells: [
                        <Link
                            href={reservations.show(r.reservation_id)}
                            className="underline"
                        >
                            #{r.reservation_id}
                        </Link>,
                        rupiah(r.amount),
                        r.guest,
                        r.property,
                        formatShort(r.checked_out),
                    ],
                }))}
            />

            <Table
                title="Selisih kas saat tutup shift"
                head={['Ditutup', 'Selisih', 'Catatan', 'Properti', 'Oleh']}
                rows={report.shift_differences.map((s) => ({
                    key: s.shift_id,
                    cells: [
                        <Link
                            href={shifts.show(s.shift_id)}
                            className="underline"
                        >
                            {s.closed_at}
                        </Link>,
                        rupiah(s.difference),
                        s.note,
                        s.property,
                        s.by,
                    ],
                }))}
            />
        </AppLayout>
    );
}

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <Card className="min-w-0">
            <p className="text-sm text-stone-600">{label}</p>
            <p className="mt-1 text-lg font-semibold break-words sm:text-xl">
                {value}
            </p>
        </Card>
    );
}

/** Tabel yang bisa digeser mendatar di HP; kolom pertama tetap terlihat. */
function Table({
    title,
    head,
    rows,
}: {
    title: string;
    head: string[];
    rows: { key: string | number; cells: ReactNode[] }[];
}) {
    return (
        <section className="space-y-2">
            <h2 className="text-lg font-semibold">{title}</h2>
            {rows.length === 0 ? (
                <Card>
                    <p className="text-sm text-stone-600">Tidak ada.</p>
                </Card>
            ) : (
                <div className="overflow-x-auto rounded-xl border border-stone-200 bg-white shadow-xs">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b border-stone-200 bg-stone-50 text-left">
                                {head.map((h, i) => (
                                    <th
                                        key={h}
                                        scope="col"
                                        className={`px-3 py-2 font-medium whitespace-nowrap ${i === 0 ? 'sticky left-0 bg-stone-50' : ''}`}
                                    >
                                        {h}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row) => (
                                <tr
                                    key={row.key}
                                    className="border-b border-stone-100 last:border-0"
                                >
                                    {row.cells.map((cell, i) => (
                                        <td
                                            key={i}
                                            className={`px-3 py-2 whitespace-nowrap ${i === 0 ? 'sticky left-0 bg-white font-medium' : ''}`}
                                        >
                                            {cell}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </section>
    );
}
