import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import {
    Button,
    Card,
    Empty,
    Field,
    Input,
    PageHeader,
    Panel,
    Select,
    buttonClass,
    table,
    textLink,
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
    const exportClass = buttonClass('secondary');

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

            <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-line bg-line lg:grid-cols-4">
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
            </dl>
            <p className="max-w-[75ch] text-sm text-ink-soft">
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
                            className={textLink}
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
                            className={textLink}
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
        <div className="min-w-0 bg-white p-4 sm:px-5">
            <dt className="text-sm text-ink-soft">{label}</dt>
            <dd className="mt-1 text-lg font-medium tracking-[-0.01em] break-words sm:text-xl">
                {value}
            </dd>
        </div>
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
        <Panel title={title}>
            {rows.length === 0 ? (
                <Empty>Tidak ada.</Empty>
            ) : (
                <div className="max-h-[32rem] overflow-auto">
                    <table className={table.table}>
                        <thead className="sticky top-0 z-10 bg-surface text-ink-faint">
                            <tr>
                                {head.map((h, i) => (
                                    <th
                                        key={h}
                                        scope="col"
                                        className={`${table.th} ${i === 0 ? 'sticky left-0 bg-surface' : ''}`}
                                    >
                                        {h}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className={table.body}>
                            {rows.map((row) => (
                                <tr key={row.key}>
                                    {row.cells.map((cell, i) => (
                                        <td
                                            key={i}
                                            className={`${table.td} whitespace-nowrap ${i === 0 ? 'sticky left-0 bg-white font-medium' : ''}`}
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
        </Panel>
    );
}
