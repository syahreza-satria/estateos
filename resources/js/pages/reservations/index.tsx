import { Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    Badge,
    Button,
    Empty,
    Input,
    PageHeader,
    table,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatShort } from '@/lib/dates';
import type { StatusValue } from '@/lib/reservation';
import { statusLabel, statusTone } from '@/lib/reservation';
import reservations from '@/routes/reservations';
import type { Option } from '@/types';
import { cn } from '@/lib/utils';

type Row = {
    id: number;
    guest: string;
    phone: string | null;
    status: StatusValue;
    source: string;
    ota_ref: string | null;
    rooms: { number: string; check_in: string; check_out: string }[];
};

type Approval = {
    reservation_id: number;
    property: string;
    guest: string;
    reasons: string[];
};

type Paginator = {
    data: Row[];
    prev_page_url: string | null;
    next_page_url: string | null;
    current_page: number;
    last_page: number;
    total: number;
};

export default function ReservationsIndex({
    approvals,
    filters,
    statuses,
    reservations: page,
}: {
    approvals: Approval[];
    filters: { q: string; status: string | null };
    statuses: Option[];
    reservations: Paginator;
}) {
    const [q, setQ] = useState(filters.q);
    const status = filters.status ?? '';

    const load = (nextStatus: string) =>
        router.get(
            reservations.index.url(),
            { q: q || undefined, status: nextStatus || undefined },
            { preserveState: true },
        );

    const search = (e: FormEvent) => {
        e.preventDefault();
        load(status);
    };

    const dates = (r: Row) =>
        r.rooms
            .map(
                (s) =>
                    `${formatShort(s.check_in)} – ${formatShort(s.check_out)}`,
            )
            .join(', ');
    const roomNumbers = (r: Row) => r.rooms.map((s) => s.number).join(', ');

    return (
        <AppLayout title="Reservasi">
            <PageHeader
                title="Reservasi"
                description="Cari berdasarkan nama tamu, nomor HP, nomor booking OTA, atau nomor reservasi."
            />
            {approvals.length > 0 && (
                <section
                    aria-labelledby="approvals"
                    className="rounded-2xl bg-lemon-soft p-4 text-lemon-ink sm:p-5"
                >
                    <h2 id="approvals" className="font-semibold">
                        Menunggu persetujuan Anda ({approvals.length})
                    </h2>
                    <ul className="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        {approvals.map((a) => (
                            <li key={a.reservation_id}>
                                <Link
                                    href={reservations.show(a.reservation_id)}
                                    className="block h-full rounded-[5px] bg-lemon p-3 text-sm shadow-note transition-transform hover:-translate-y-0.5 hover:-rotate-1"
                                >
                                    <span className="font-semibold">
                                        #{a.reservation_id} · {a.guest}
                                    </span>{' '}
                                    ({a.property})
                                    <br />
                                    {a.reasons.join(' · ')}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <div className="flex flex-wrap items-center justify-between gap-3">
                <nav
                    aria-label="Filter status"
                    className="-mx-4 flex [scrollbar-width:none] gap-1.5 overflow-x-auto px-4 lg:mx-0 lg:px-0"
                >
                    {[{ value: '', label: 'Semua' }, ...statuses].map((s) => (
                        <button
                            key={s.value}
                            type="button"
                            aria-pressed={status === s.value}
                            onClick={() => load(String(s.value))}
                            className={cn(
                                'min-h-11 cursor-pointer rounded-full border px-4 text-sm font-medium whitespace-nowrap lg:min-h-9',
                                status === s.value
                                    ? 'border-ink bg-ink text-white'
                                    : 'border-line bg-white text-ink-soft hover:border-line-strong',
                            )}
                        >
                            {s.label}
                        </button>
                    ))}
                </nav>
                <form
                    onSubmit={search}
                    className="flex w-full gap-2 lg:w-96"
                    role="search"
                >
                    <div className="relative min-w-0 flex-1">
                        <Search
                            aria-hidden="true"
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-faint"
                        />
                        <Input
                            type="search"
                            aria-label="Cari reservasi"
                            placeholder="Nama, HP, no. OTA, #"
                            className="pl-9"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </div>
                    <Button type="submit">Cari</Button>
                </form>
            </div>

            {page.data.length === 0 ? (
                <div className={table.wrap}>
                    <Empty>Tidak ada reservasi yang cocok.</Empty>
                </div>
            ) : (
                <>
                    <div className={cn(table.wrap, 'hidden md:block')}>
                        <table className={table.table}>
                            <thead className={table.head}>
                                <tr>
                                    {[
                                        'Tamu',
                                        'Kamar',
                                        'Tanggal',
                                        'Sumber',
                                        'Status',
                                    ].map((h) => (
                                        <th key={h} className={table.th}>
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className={table.body}>
                                {page.data.map((r) => (
                                    <tr
                                        key={r.id}
                                        onClick={() =>
                                            router.visit(
                                                reservations.show.url(r.id),
                                            )
                                        }
                                        className="cursor-pointer hover:bg-surface"
                                    >
                                        <td className={table.td}>
                                            <Link
                                                href={reservations.show(r.id)}
                                                onClick={(e) =>
                                                    e.stopPropagation()
                                                }
                                                className="font-semibold hover:underline"
                                            >
                                                {r.guest}
                                            </Link>
                                            <span className="block text-ink-faint">
                                                #{r.id} ·{' '}
                                                {r.phone ?? 'Tanpa nomor HP'}
                                            </span>
                                        </td>
                                        <td className={table.td}>
                                            {roomNumbers(r)}
                                        </td>
                                        <td className={table.td}>{dates(r)}</td>
                                        <td className={table.td}>
                                            {r.source}
                                            {r.ota_ref && (
                                                <span className="block text-ink-faint">
                                                    {r.ota_ref}
                                                </span>
                                            )}
                                        </td>
                                        <td className={table.td}>
                                            <Badge tone={statusTone[r.status]}>
                                                {statusLabel[r.status]}
                                            </Badge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <ul className="space-y-2 md:hidden">
                        {page.data.map((r) => (
                            <li key={r.id}>
                                <Link
                                    href={reservations.show(r.id)}
                                    className="block rounded-2xl border border-line bg-white p-4"
                                >
                                    <span className="flex items-start justify-between gap-2">
                                        <span className="min-w-0 truncate font-semibold">
                                            {r.guest}
                                        </span>
                                        <Badge tone={statusTone[r.status]}>
                                            {statusLabel[r.status]}
                                        </Badge>
                                    </span>
                                    <span className="mt-1 block text-sm text-ink-soft">
                                        Kamar {roomNumbers(r)} · {dates(r)}
                                    </span>
                                    <span className="block truncate text-sm text-ink-faint">
                                        #{r.id} · {r.phone ?? 'Tanpa nomor HP'}{' '}
                                        · {r.source}
                                        {r.ota_ref ? ` · ${r.ota_ref}` : ''}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </>
            )}

            {page.last_page > 1 && (
                <nav
                    aria-label="Halaman"
                    className="flex items-center justify-between"
                >
                    <Button
                        variant="secondary"
                        disabled={!page.prev_page_url}
                        onClick={() =>
                            page.prev_page_url &&
                            router.visit(page.prev_page_url)
                        }
                    >
                        Sebelumnya
                    </Button>
                    <span className="text-sm text-ink-soft">
                        Halaman {page.current_page} dari {page.last_page}
                    </span>
                    <Button
                        variant="secondary"
                        disabled={!page.next_page_url}
                        onClick={() =>
                            page.next_page_url &&
                            router.visit(page.next_page_url)
                        }
                    >
                        Berikutnya
                    </Button>
                </nav>
            )}
        </AppLayout>
    );
}
