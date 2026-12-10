import { Link } from '@inertiajs/react';
import { CountUp } from '@/components/motion';
import {
    Badge,
    LinkButton,
    Notice,
    PageHeader,
    Panel,
    table,
} from '@/components/ui';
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
    const rows: { label: string; value: (f: Figures) => string }[] = [
        { label: 'Okupansi', value: (f) => percent(f.occupancy) },
        {
            label: 'Kamar terisi / kosong',
            value: (f) => `${f.occupied} / ${f.empty}`,
        },
        { label: 'Perbaikan', value: (f) => String(f.repair) },
        {
            label: 'Check-in selesai',
            value: (f) => `${f.check_ins.done} dari ${f.check_ins.total}`,
        },
        {
            label: 'Check-out selesai',
            value: (f) => `${f.check_outs.done} dari ${f.check_outs.total}`,
        },
        { label: 'Pendapatan', value: (f) => rupiah(f.revenue) },
        { label: 'Uang diterima', value: (f) => rupiah(f.received) },
        { label: 'Tunai belum disetor', value: (f) => rupiah(f.undeposited) },
    ];

    const money = [
        {
            label: 'Pendapatan hari ini',
            value: total.revenue,
            format: rupiah,
            hint: 'Nilai menginap malam ini',
        },
        {
            label: 'Uang diterima hari ini',
            value: total.received,
            format: rupiah,
            hint: 'Semua metode',
        },
        {
            label: 'Tunai belum disetor',
            value: total.undeposited,
            format: rupiah,
            hint: `Laci ${rupiah(total.drawer)} · belum diterima ${rupiah(total.unconfirmed)}`,
        },
        {
            label: 'Okupansi malam ini',
            value: total.occupancy,
            format: percent,
            hint: `${total.sold} dari ${total.available} kamar terjual`,
        },
    ];

    return (
        <AppLayout title="Beranda">
            <PageHeader
                title="Hari ini"
                description={`${formatDate(date)} · semua properti`}
                actions={
                    <LinkButton variant="secondary" href={reports.index()}>
                        Laporan
                    </LinkButton>
                }
            />

            {(pending.reservations > 0 || pending.cash > 0) && (
                <Notice className="flex flex-wrap items-center gap-x-5 gap-y-1">
                    <h2 className="font-semibold">Menunggu tindakan Anda</h2>
                    {pending.reservations > 0 && (
                        <Link
                            href={reservations.index()}
                            className="inline-flex min-h-11 items-center font-medium underline lg:min-h-8"
                        >
                            {pending.reservations} reservasi perlu persetujuan
                        </Link>
                    )}
                    {pending.cash > 0 && (
                        <Link
                            href={shifts.index()}
                            className="inline-flex min-h-11 items-center font-medium underline lg:min-h-8"
                        >
                            {pending.cash} setoran/void kas
                        </Link>
                    )}
                </Notice>
            )}

            <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-line bg-line xl:grid-cols-4">
                {money.map((m) => (
                    <div key={m.label} className="min-w-0 bg-white p-4 sm:p-5">
                        <dt className="text-sm text-ink-soft">{m.label}</dt>
                        <dd className="mt-1 text-xl font-medium tracking-[-0.02em] break-words sm:text-2xl">
                            <CountUp value={m.value} format={m.format} />
                        </dd>
                        <dd className="mt-1 text-xs text-ink-faint">
                            {m.hint}
                        </dd>
                    </div>
                ))}
            </dl>

            <Panel id="per-properti" title="Per properti">
                <div className="hidden overflow-x-auto lg:block">
                    <table className={table.table}>
                        <thead className={table.head}>
                            <tr>
                                <th className={table.th}>
                                    <span className="sr-only">Ukuran</span>
                                </th>
                                {properties.map((p) => (
                                    <th
                                        key={p.id}
                                        scope="col"
                                        className={`${table.th} text-right text-sm text-ink`}
                                    >
                                        {p.name}
                                        <span className="mt-1 block">
                                            <ShiftBadge open={p.shift_open} />
                                        </span>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className={table.body}>
                            {rows.map((row) => (
                                <tr key={row.label}>
                                    <th
                                        scope="row"
                                        className="px-5 py-3 font-normal text-ink-soft"
                                    >
                                        {row.label}
                                    </th>
                                    {properties.map((p) => (
                                        <td
                                            key={p.id}
                                            className={`${table.td} text-right font-medium whitespace-nowrap`}
                                        >
                                            {row.value(p)}
                                            {row.label === 'Okupansi' && (
                                                <Bar value={p.occupancy} />
                                            )}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <ul className="divide-y divide-line lg:hidden">
                    {properties.map((p) => (
                        <li key={p.id} className="p-4">
                            <div className="flex items-start justify-between gap-2">
                                <h3 className="font-semibold">{p.name}</h3>
                                <ShiftBadge open={p.shift_open} />
                            </div>
                            <Bar value={p.occupancy} />
                            <dl className="mt-3 space-y-1 text-sm">
                                {rows.map((row) => (
                                    <div
                                        key={row.label}
                                        className="flex justify-between gap-3"
                                    >
                                        <dt className="text-ink-soft">
                                            {row.label}
                                        </dt>
                                        <dd className="font-medium whitespace-nowrap">
                                            {row.value(p)}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </li>
                    ))}
                </ul>
            </Panel>
        </AppLayout>
    );
}

function ShiftBadge({ open }: { open: boolean }) {
    return (
        <Badge tone={open ? 'green' : 'stone'}>
            {open ? 'Shift buka' : 'Shift tutup'}
        </Badge>
    );
}

function Bar({ value }: { value: number }) {
    return (
        <span
            aria-hidden="true"
            className="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-line-soft"
        >
            <span
                className="block h-full rounded-full bg-action"
                style={{ width: `${value}%` }}
            />
        </span>
    );
}
