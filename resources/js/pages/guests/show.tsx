import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent } from 'react';
import {
    Badge,
    Button,
    Empty,
    Field,
    Input,
    PageHeader,
    Panel,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/dates';
import { statusLabel, statusTone } from '@/lib/reservation';
import type { StatusValue } from '@/lib/reservation';
import guestRoutes from '@/routes/guests';
import reservationRoutes from '@/routes/reservations';

type Guest = { id: number; name: string; phone: string | null };
type Reservation = {
    id: number;
    property: string | null;
    status: StatusValue;
    rooms: { number: string; check_in: string; check_out: string }[];
};

export default function GuestShow({
    guest,
    reservations,
}: {
    guest: Guest;
    reservations: Reservation[];
}) {
    return (
        <AppLayout title={guest.name}>
            <Link
                href={guestRoutes.index()}
                className="inline-flex min-h-9 items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-ink"
            >
                <ArrowLeft aria-hidden="true" className="size-4" />
                Daftar tamu
            </Link>
            <PageHeader
                title={guest.name}
                description={guest.phone ?? 'Tanpa nomor HP'}
            />

            <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <Panel id="riwayat" title="Riwayat reservasi">
                    {reservations.length === 0 ? (
                        <Empty>Belum ada reservasi.</Empty>
                    ) : (
                        <ul className="divide-y divide-line-soft">
                            {reservations.map((r) => (
                                <li key={r.id}>
                                    <Link
                                        href={reservationRoutes.show(r.id)}
                                        className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm hover:bg-surface sm:px-5"
                                    >
                                        <span>
                                            <span className="block font-semibold">
                                                {r.rooms
                                                    .map(
                                                        (s) =>
                                                            `Kamar ${s.number}, ${formatDate(s.check_in)} – ${formatDate(s.check_out)}`,
                                                    )
                                                    .join(' · ')}
                                            </span>
                                            <span className="text-ink-faint">
                                                #{r.id} · {r.property}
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
                <ContactForm
                    key={`${guest.name}|${guest.phone}`}
                    guest={guest}
                />
            </div>
        </AppLayout>
    );
}

function ContactForm({ guest }: { guest: Guest }) {
    const form = useForm({ name: guest.name, phone: guest.phone ?? '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(guestRoutes.update.url(guest.id), { preserveScroll: true });
    };

    return (
        <Panel id="data" title="Data tamu">
            <form onSubmit={submit} className="space-y-3 p-4 sm:p-5">
                <Field
                    label="Nama tamu"
                    htmlFor="name"
                    error={form.errors.name}
                >
                    <Input
                        id="name"
                        required
                        maxLength={120}
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                </Field>
                <Field
                    label="Nomor HP"
                    htmlFor="phone"
                    error={form.errors.phone}
                    hint="Perubahan berlaku di semua reservasi tamu ini."
                >
                    <Input
                        id="phone"
                        type="tel"
                        maxLength={20}
                        value={form.data.phone}
                        onChange={(e) => form.setData('phone', e.target.value)}
                    />
                </Field>
                <Button
                    type="submit"
                    variant="secondary"
                    disabled={form.processing || !form.isDirty}
                >
                    Simpan data tamu
                </Button>
            </form>
        </Panel>
    );
}
