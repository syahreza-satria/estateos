import { Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    Badge,
    Button,
    Card,
    Field,
    Input,
    PageHeader,
    Select,
    Textarea,
} from '@/components/ui';
import type {
    Folio,
    MethodOption,
    PaymentRow,
} from '@/components/folio-section';
import { FolioSection } from '@/components/folio-section';
import AppLayout from '@/layouts/app-layout';
import { addDays, diffDays, formatDate } from '@/lib/dates';
import { rupiah } from '@/lib/format';
import type { Source, StatusValue } from '@/lib/reservation';
import { statusLabel, statusTone } from '@/lib/reservation';
import { calendar } from '@/routes';
import reservations from '@/routes/reservations';
import reservationRooms from '@/routes/reservation-rooms';

type Reservation = {
    id: number;
    status: StatusValue;
    status_label: string;
    source: string;
    ota_ref: string | null;
    adults: number;
    notes: string | null;
    created_by: string | null;
    created_at: string | null;
    guest: {
        name: string;
        phone: string | null;
        id_type: string | null;
        id_number: string | null;
    };
};
type Stay = {
    id: number;
    room_id: number;
    room: string;
    type: string;
    check_in: string;
    check_out: string;
    nights: number;
    rate: number;
    total: number;
    is_active: boolean;
};
type Action = { value: string; label: string };
type Checkout = {
    requested_at: string | null;
    receivable_amount: number;
    checked_in_at: string | null;
    checked_out_at: string | null;
};
type RoomOption = { id: number; number: string; type: string };

const confirmText: Record<string, string> = {
    batal: 'Batalkan reservasi ini? Kamar akan dilepas dan tidak dapat diaktifkan kembali.',
    no_show: 'Tandai tamu sebagai no-show? Kamar akan dilepas.',
};

export default function ReservationShow({
    reservation,
    stays,
    actions,
    canReschedule,
    canCheckIn,
    canCheckOut,
    isOwner,
    hasOpenShift,
    idTypes,
    canExtend,
    today,
    checkout,
    folio,
    payments,
    methods,
    rooms,
    sources,
}: {
    reservation: Reservation;
    stays: Stay[];
    actions: Action[];
    canReschedule: boolean;
    canCheckIn: boolean;
    canCheckOut: boolean;
    isOwner: boolean;
    hasOpenShift: boolean;
    idTypes: string[];
    canExtend: boolean;
    today: string;
    checkout: Checkout;
    folio: Folio;
    payments: PaymentRow[];
    methods: MethodOption[];
    rooms: RoomOption[];
    sources: Source[];
}) {
    const changeStatus = (a: Action) => {
        if (
            window.confirm(
                confirmText[a.value] ?? `Ubah status menjadi ${a.label}?`,
            )
        ) {
            router.put(reservations.status.url(reservation.id), {
                status: a.value,
            });
        }
    };

    const checkIn = () => {
        if (
            window.confirm(
                'Check-in tamu sekarang? Biaya kamar akan dicatat di folio.',
            )
        ) {
            router.post(reservations.checkIn.url(reservation.id));
        }
    };

    const checkOutNow = () => {
        if (
            window.confirm(
                'Check-out tamu sekarang? Malam yang belum terpakai tidak ditagih.',
            )
        ) {
            router.post(reservations.checkOut.url(reservation.id));
        }
    };

    const checkOutWithReceivable = () => {
        if (
            window.confirm(
                `Check-out dengan sisa tagihan ${rupiah(folio.balance)}? Sisa dicatat sebagai piutang atas persetujuan Anda.`,
            )
        ) {
            router.post(reservations.checkOut.url(reservation.id), {
                accept_receivable: 1,
            });
        }
    };

    const requestApproval = () => {
        router.post(reservations.checkOutRequest.url(reservation.id));
    };

    const unpaid = folio.balance > 0;

    return (
        <AppLayout title={`Reservasi #${reservation.id}`}>
            <PageHeader
                title={`Reservasi #${reservation.id}`}
                description={reservation.guest.name}
                actions={
                    <>
                        <Link
                            href={reservations.index()}
                            className="inline-flex min-h-11 items-center rounded-lg border border-stone-300 bg-white px-4 text-sm font-medium hover:bg-stone-50"
                        >
                            Daftar reservasi
                        </Link>
                        {actions.map((a) => (
                            <Button
                                key={a.value}
                                variant="secondary"
                                className={
                                    a.value === 'batal'
                                        ? 'text-red-700'
                                        : undefined
                                }
                                onClick={() => changeStatus(a)}
                            >
                                {a.label}
                            </Button>
                        ))}
                        {canCheckIn && (
                            <Button onClick={checkIn}>Check-in</Button>
                        )}
                        {canCheckOut && (
                            <Button onClick={checkOutNow}>Check-out</Button>
                        )}
                    </>
                }
            />

            <Card>
                <div className="flex flex-wrap items-center gap-3">
                    <Badge tone={statusTone[reservation.status]}>
                        {statusLabel[reservation.status]}
                    </Badge>
                    <span className="text-sm text-stone-600">
                        Dibuat {reservation.created_at}
                        {reservation.created_by
                            ? ` oleh ${reservation.created_by}`
                            : ''}
                    </span>
                </div>
                <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt className="text-stone-500">Tamu</dt>
                        <dd className="font-medium">
                            {reservation.guest.name}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-stone-500">Nomor HP</dt>
                        <dd className="font-medium">
                            {reservation.guest.phone ?? '-'}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-stone-500">Total tagihan</dt>
                        <dd className="font-medium">{rupiah(folio.total)}</dd>
                    </div>
                </dl>
                {reservation.status === 'tentatif' && (
                    <p className="mt-4 text-sm text-stone-600">
                        Reservasi otomatis terkonfirmasi saat pembayaran pertama
                        (DP atau prabayar OTA) dicatat.
                    </p>
                )}
                {checkout.receivable_amount > 0 && (
                    <p className="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-950">
                        Check-out dengan piutang{' '}
                        {rupiah(checkout.receivable_amount)}.
                    </p>
                )}
                {canCheckOut && unpaid && (
                    <div className="mt-4 space-y-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-950">
                        <p>
                            Sisa tagihan {rupiah(folio.balance)}. Check-out
                            hanya bisa jika lunas; jika tidak, owner harus
                            menyetujui dan sisanya dicatat sebagai piutang.
                        </p>
                        {checkout.requested_at && !isOwner && (
                            <p className="font-medium">
                                Permintaan persetujuan sudah dikirim ke owner.
                            </p>
                        )}
                        {isOwner ? (
                            <Button onClick={checkOutWithReceivable}>
                                Check-out dengan piutang
                            </Button>
                        ) : (
                            !checkout.requested_at && (
                                <Button
                                    variant="secondary"
                                    onClick={requestApproval}
                                >
                                    Minta persetujuan owner
                                </Button>
                            )
                        )}
                    </div>
                )}
                {isOwner && checkout.requested_at && canCheckOut && !unpaid && (
                    <p className="mt-4 text-sm text-stone-600">
                        Ada permintaan check-out dari resepsionis; tagihan kini
                        lunas.
                    </p>
                )}
            </Card>

            <FolioSection
                reservationId={reservation.id}
                folio={folio}
                payments={payments}
                methods={methods}
                isOwner={isOwner}
                hasOpenShift={hasOpenShift}
                canPay={
                    reservation.status !== 'batal' &&
                    reservation.status !== 'no_show'
                }
            />

            <section aria-labelledby="kamar-reservasi" className="space-y-3">
                <h2 id="kamar-reservasi" className="text-lg font-semibold">
                    Kamar dan tanggal
                </h2>
                {stays.map((s) => (
                    <StayCard
                        key={s.id}
                        stay={s}
                        rooms={rooms}
                        canReschedule={canReschedule && s.is_active}
                        extendFrom={canExtend && s.is_active ? today : null}
                    />
                ))}
                <Link
                    href={calendar.url({
                        query: { start: addDays(stays[0]?.check_in ?? '', -1) },
                    })}
                    className="text-sm text-emerald-800 underline"
                >
                    Lihat di kalender
                </Link>
            </section>

            <IdentityForm reservation={reservation} types={idTypes} />

            <DetailsForm reservation={reservation} sources={sources} />
        </AppLayout>
    );
}

function StayCard({
    stay,
    rooms,
    canReschedule,
    extendFrom,
}: {
    stay: Stay;
    rooms: RoomOption[];
    canReschedule: boolean;
    extendFrom: string | null;
}) {
    const form = useForm({
        room_id: String(stay.room_id),
        check_in: stay.check_in,
        check_out: stay.check_out,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(reservationRooms.update.url(stay.id), {
            preserveScroll: true,
        });
    };

    const nights = Math.max(
        0,
        diffDays(form.data.check_in, form.data.check_out),
    );

    return (
        <Card>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="font-medium">
                    Kamar {stay.room}{' '}
                    <span className="font-normal text-stone-600">
                        · {stay.type}
                    </span>
                </p>
                {!stay.is_active && <Badge tone="red">Dilepas</Badge>}
            </div>
            <p className="mt-1 text-sm text-stone-700">
                {formatDate(stay.check_in)} – {formatDate(stay.check_out)} ·{' '}
                {stay.nights} malam · {rupiah(stay.rate)} per malam ·{' '}
                <strong>{rupiah(stay.total)}</strong>
            </p>

            {extendFrom && <ExtendForm stay={stay} today={extendFrom} />}

            {canReschedule && (
                <details className="mt-3">
                    <summary className="min-h-11 cursor-pointer py-2 text-sm font-medium text-emerald-800">
                        Ubah kamar atau tanggal
                    </summary>
                    <form onSubmit={submit} className="mt-2 space-y-3">
                        <Field
                            label="Kamar"
                            htmlFor={`room-${stay.id}`}
                            error={form.errors.room_id}
                        >
                            <Select
                                id={`room-${stay.id}`}
                                value={form.data.room_id}
                                onChange={(e) =>
                                    form.setData('room_id', e.target.value)
                                }
                            >
                                {rooms.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        {r.number} · {r.type}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <div className="grid grid-cols-2 gap-3">
                            <Field
                                label="Check-in"
                                htmlFor={`in-${stay.id}`}
                                error={form.errors.check_in}
                            >
                                <Input
                                    id={`in-${stay.id}`}
                                    type="date"
                                    required
                                    value={form.data.check_in}
                                    onChange={(e) =>
                                        form.setData('check_in', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Check-out"
                                htmlFor={`out-${stay.id}`}
                                error={form.errors.check_out}
                            >
                                <Input
                                    id={`out-${stay.id}`}
                                    type="date"
                                    required
                                    value={form.data.check_out}
                                    onChange={(e) =>
                                        form.setData(
                                            'check_out',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        <p className="text-sm text-stone-600">{nights} malam</p>
                        <Button type="submit" disabled={form.processing}>
                            Simpan perubahan
                        </Button>
                    </form>
                </details>
            )}
        </Card>
    );
}

function DetailsForm({
    reservation,
    sources,
}: {
    reservation: Reservation;
    sources: Source[];
}) {
    const form = useForm({
        source: reservation.source,
        ota_ref: reservation.ota_ref ?? '',
        adults: String(reservation.adults),
        notes: reservation.notes ?? '',
    });
    const isOta =
        sources.find((s) => s.value === form.data.source)?.ota ?? false;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(reservations.update.url(reservation.id), {
            preserveScroll: true,
        });
    };

    return (
        <section aria-labelledby="detail-reservasi" className="space-y-3">
            <h2 id="detail-reservasi" className="text-lg font-semibold">
                Detail
            </h2>
            <Card className="max-w-lg">
                <form onSubmit={submit} className="space-y-4">
                    <Field
                        label="Sumber"
                        htmlFor="source"
                        error={form.errors.source}
                    >
                        <Select
                            id="source"
                            value={form.data.source}
                            onChange={(e) =>
                                form.setData('source', e.target.value)
                            }
                        >
                            {sources.map((s) => (
                                <option key={s.value} value={s.value}>
                                    {s.label}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    {isOta && (
                        <Field
                            label="Nomor booking OTA"
                            htmlFor="ota_ref"
                            error={form.errors.ota_ref}
                        >
                            <Input
                                id="ota_ref"
                                required
                                value={form.data.ota_ref}
                                onChange={(e) =>
                                    form.setData('ota_ref', e.target.value)
                                }
                            />
                        </Field>
                    )}
                    <Field
                        label="Jumlah tamu"
                        htmlFor="adults"
                        error={form.errors.adults}
                    >
                        <Input
                            id="adults"
                            type="number"
                            min={1}
                            max={20}
                            required
                            value={form.data.adults}
                            onChange={(e) =>
                                form.setData('adults', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Catatan"
                        htmlFor="notes"
                        error={form.errors.notes}
                    >
                        <Textarea
                            id="notes"
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                    </Field>
                    <Button type="submit" disabled={form.processing}>
                        Simpan detail
                    </Button>
                </form>
            </Card>
        </section>
    );
}

function ExtendForm({ stay, today }: { stay: Stay; today: string }) {
    // Paling cepat: sehari setelah check-out lama, dan setelah hari ini.
    const earliest = addDays(
        stay.check_out > today ? stay.check_out : today,
        1,
    );
    const form = useForm({ check_out: earliest });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (
            window.confirm(
                `Perpanjang sampai ${formatDate(form.data.check_out)}? Malam tambahan ditagih ${rupiah(stay.rate)} per malam.`,
            )
        ) {
            form.post(reservationRooms.extend.url(stay.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <details className="mt-3">
            <summary className="min-h-11 cursor-pointer py-2 text-sm font-medium text-emerald-800">
                Perpanjang menginap
            </summary>
            <form onSubmit={submit} className="mt-2 max-w-sm space-y-3">
                <Field
                    label="Check-out baru"
                    htmlFor={`extend-${stay.id}`}
                    error={form.errors.check_out}
                >
                    <Input
                        id={`extend-${stay.id}`}
                        type="date"
                        required
                        min={earliest}
                        value={form.data.check_out}
                        onChange={(e) =>
                            form.setData('check_out', e.target.value)
                        }
                    />
                </Field>
                <Button type="submit" disabled={form.processing}>
                    Perpanjang
                </Button>
            </form>
        </details>
    );
}

function IdentityForm({
    reservation,
    types,
}: {
    reservation: Reservation;
    types: string[];
}) {
    const { guest } = reservation;
    const form = useForm({ id_type: guest.id_type ?? 'KTP', id_number: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(reservations.identity.url(reservation.id), {
            preserveScroll: true,
            onSuccess: () => form.reset('id_number'),
        });
    };

    return (
        <section aria-labelledby="identitas" className="space-y-3">
            <h2 id="identitas" className="text-lg font-semibold">
                Identitas tamu
            </h2>
            <Card className="max-w-lg">
                <p className="text-sm text-stone-700">
                    {guest.id_number
                        ? `Tersimpan: ${guest.id_type} ${guest.id_number}`
                        : 'Belum dicatat.'}
                </p>
                <form onSubmit={submit} className="mt-3 space-y-3">
                    <Field
                        label="Jenis"
                        htmlFor="id_type"
                        error={form.errors.id_type}
                    >
                        <Select
                            id="id_type"
                            value={form.data.id_type}
                            onChange={(e) =>
                                form.setData('id_type', e.target.value)
                            }
                        >
                            {types.map((t) => (
                                <option key={t} value={t}>
                                    {t}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field
                        label={guest.id_number ? 'Ganti nomor' : 'Nomor'}
                        htmlFor="id_number"
                        error={form.errors.id_number}
                    >
                        <Input
                            id="id_number"
                            required
                            maxLength={50}
                            autoComplete="off"
                            value={form.data.id_number}
                            onChange={(e) =>
                                form.setData('id_number', e.target.value)
                            }
                        />
                    </Field>
                    <Button type="submit" disabled={form.processing}>
                        Simpan identitas
                    </Button>
                </form>
            </Card>
        </section>
    );
}
