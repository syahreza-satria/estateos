import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    Badge,
    Button,
    Card,
    Input,
    PageHeader,
    Select,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatShort } from '@/lib/dates';
import type { StatusValue } from '@/lib/reservation';
import { statusLabel, statusTone } from '@/lib/reservation';
import reservations from '@/routes/reservations';
import type { Option } from '@/types';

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
    const [status, setStatus] = useState(filters.status ?? '');

    const search = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            reservations.index.url(),
            { q: q || undefined, status: status || undefined },
            { preserveState: true },
        );
    };

    return (
        <AppLayout title="Reservasi">
            <PageHeader
                title="Reservasi"
                description="Cari berdasarkan nama tamu, nomor HP, nomor booking OTA, atau nomor reservasi."
            />
            {approvals.length > 0 && (
                <section aria-labelledby="approvals">
                    <Card className="border-amber-400 bg-amber-50">
                        <h2
                            id="approvals"
                            className="font-semibold text-amber-950"
                        >
                            Menunggu persetujuan Anda ({approvals.length})
                        </h2>
                        <ul className="mt-2 divide-y divide-amber-200 text-sm text-amber-950">
                            {approvals.map((a) => (
                                <li key={a.reservation_id}>
                                    <Link
                                        href={reservations.show(
                                            a.reservation_id,
                                        )}
                                        className="block py-2 hover:underline"
                                    >
                                        <span className="font-medium">
                                            #{a.reservation_id} · {a.guest}
                                        </span>{' '}
                                        <span className="text-amber-900">
                                            ({a.property})
                                        </span>
                                        <br />
                                        {a.reasons.join(' · ')}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </Card>
                </section>
            )}
            <form
                onSubmit={search}
                className="flex flex-wrap gap-2"
                role="search"
            >
                <div className="min-w-0 flex-1 basis-64">
                    <Input
                        type="search"
                        aria-label="Cari reservasi"
                        placeholder="Nama, HP, nomor OTA, atau #reservasi"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                </div>
                <Select
                    aria-label="Filter status"
                    className="w-auto"
                    value={status}
                    onChange={(e) => setStatus(e.target.value)}
                >
                    <option value="">Semua status</option>
                    {statuses.map((s) => (
                        <option key={s.value} value={s.value}>
                            {s.label}
                        </option>
                    ))}
                </Select>
                <Button type="submit">Cari</Button>
            </form>

            {page.data.length === 0 ? (
                <Card>
                    <p className="text-stone-600">
                        Tidak ada reservasi yang cocok.
                    </p>
                </Card>
            ) : (
                <ul className="space-y-2">
                    {page.data.map((r) => (
                        <li key={r.id}>
                            <Link
                                href={reservations.show(r.id)}
                                className="block rounded-xl border border-stone-200 bg-white p-4 shadow-xs hover:border-emerald-700"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            #{r.id} · {r.guest}
                                        </p>
                                        <p className="truncate text-sm text-stone-600">
                                            {r.phone ?? 'Tanpa nomor HP'} ·{' '}
                                            {r.source}
                                            {r.ota_ref ? ` · ${r.ota_ref}` : ''}
                                        </p>
                                    </div>
                                    <Badge tone={statusTone[r.status]}>
                                        {statusLabel[r.status]}
                                    </Badge>
                                </div>
                                <p className="mt-2 text-sm text-stone-700">
                                    {r.rooms
                                        .map(
                                            (s) =>
                                                `Kamar ${s.number}: ${formatShort(s.check_in)} – ${formatShort(s.check_out)}`,
                                        )
                                        .join(' · ')}
                                </p>
                            </Link>
                        </li>
                    ))}
                </ul>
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
                    <span className="text-sm text-stone-600">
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
