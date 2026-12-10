import { Link, router, useForm } from '@inertiajs/react';
import { celebrate, revealDetails } from '@/lib/motion';
import { unlessRejected } from '@/lib/forms';
import { confirmAction } from '@/lib/dialog';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent } from 'react';
import {
    Badge,
    Button,
    Field,
    Input,
    Notice,
    PageHeader,
    Panel,
    Select,
    Textarea,
    textLink,
} from '@/components/ui';
import type {
    Folio,
    MethodOption,
    PaymentRow,
} from '@/components/folio-section';
import {
    BillSummary,
    FolioLedger,
    PaymentList,
} from '@/components/folio-section';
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

const statusConfirm: Record<
    string,
    { title: string; text: string; confirmText: string }
> = {
    batal: {
        title: 'Batalkan reservasi ini?',
        text: 'Kamar akan dilepas dan reservasi tidak dapat diaktifkan kembali.',
        confirmText: 'Batalkan reservasi',
    },
    no_show: {
        title: 'Tandai tamu sebagai no-show?',
        text: 'Kamar akan dilepas.',
        confirmText: 'Tandai no-show',
    },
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
    const changeStatus = async (a: Action) => {
        const confirmed = await confirmAction({
            ...(statusConfirm[a.value] ?? {
                title: `Ubah status menjadi ${a.label}?`,
                confirmText: 'Ubah status',
            }),
            // "Batal" sebagai tombol tutup akan rancu dengan membatalkan reservasi.
            cancelText: 'Kembali',
            danger: a.value in statusConfirm,
        });
        if (confirmed) {
            router.put(reservations.status.url(reservation.id), {
                status: a.value,
            });
        }
    };

    const checkIn = async () => {
        const confirmed = await confirmAction({
            title: 'Check-in tamu sekarang?',
            text: 'Biaya kamar akan dicatat di folio.',
            confirmText: 'Check-in',
        });
        if (confirmed) {
            router.post(
                reservations.checkIn.url(reservation.id),
                {},
                { onSuccess: unlessRejected(celebrate) },
            );
        }
    };

    const checkOutNow = async () => {
        const confirmed = await confirmAction({
            title: 'Check-out tamu sekarang?',
            text: 'Malam yang belum terpakai tidak ditagih.',
            confirmText: 'Check-out',
        });
        if (confirmed) {
            router.post(reservations.checkOut.url(reservation.id));
        }
    };

    const checkOutWithReceivable = async () => {
        const confirmed = await confirmAction({
            title: 'Check-out dengan piutang?',
            text: `Sisa tagihan ${rupiah(folio.balance)} dicatat sebagai piutang atas persetujuan Anda.`,
            confirmText: 'Check-out',
            danger: true,
        });
        if (confirmed) {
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
            <Link
                href={reservations.index()}
                className="inline-flex min-h-9 items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-ink"
            >
                <ArrowLeft aria-hidden="true" className="size-4" />
                Daftar reservasi
            </Link>
            <PageHeader
                title={reservation.guest.name}
                description={
                    <>
                        <Badge tone={statusTone[reservation.status]}>
                            {statusLabel[reservation.status]}
                        </Badge>
                        <span>
                            Reservasi #{reservation.id}
                            {reservation.guest.phone
                                ? ` · ${reservation.guest.phone}`
                                : ''}
                            {reservation.created_at &&
                                ` · dibuat ${formatDate(reservation.created_at.slice(0, 10))} ${reservation.created_at.slice(11, 16)}`}
                            {reservation.created_by
                                ? ` oleh ${reservation.created_by}`
                                : ''}
                        </span>
                    </>
                }
                actions={
                    <>
                        {actions.map((a) => (
                            <Button
                                key={a.value}
                                variant={
                                    a.value === 'batal' ? 'danger' : 'secondary'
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

            {reservation.status === 'tentatif' && (
                <Notice>
                    Reservasi otomatis terkonfirmasi saat pembayaran pertama (DP
                    atau prabayar OTA) dicatat.
                </Notice>
            )}
            {checkout.receivable_amount > 0 && (
                <Notice>
                    Check-out dengan piutang{' '}
                    {rupiah(checkout.receivable_amount)}.
                </Notice>
            )}
            {canCheckOut && unpaid && (
                <Notice className="flex flex-wrap items-center justify-between gap-3">
                    <div className="max-w-[60ch]">
                        <p>
                            Sisa tagihan {rupiah(folio.balance)}. Check-out
                            hanya bisa jika lunas; jika tidak, owner harus
                            menyetujui dan sisanya dicatat sebagai piutang.
                        </p>
                        {checkout.requested_at && !isOwner && (
                            <p className="mt-1 font-semibold">
                                Permintaan persetujuan sudah dikirim ke owner.
                            </p>
                        )}
                    </div>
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
                </Notice>
            )}
            {isOwner && checkout.requested_at && canCheckOut && !unpaid && (
                <Notice>
                    Ada permintaan check-out dari resepsionis; tagihan kini
                    lunas.
                </Notice>
            )}

            <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="min-w-0 space-y-5">
                    <Panel
                        id="kamar-reservasi"
                        title="Kamar dan tanggal"
                        actions={
                            <Link
                                href={calendar.url({
                                    query: {
                                        start: addDays(
                                            stays[0]?.check_in ?? '',
                                            -1,
                                        ),
                                    },
                                })}
                                className={`text-sm ${textLink}`}
                            >
                                Lihat di kalender
                            </Link>
                        }
                    >
                        <ul className="divide-y divide-line-soft">
                            {stays.map((s) => (
                                <StayCard
                                    key={s.id}
                                    stay={s}
                                    rooms={rooms}
                                    canReschedule={canReschedule && s.is_active}
                                    extendFrom={
                                        canExtend && s.is_active ? today : null
                                    }
                                />
                            ))}
                        </ul>
                    </Panel>

                    <FolioLedger
                        reservationId={reservation.id}
                        folio={folio}
                        isOwner={isOwner}
                    />

                    <PaymentList
                        rows={payments}
                        isOwner={isOwner}
                        canEdit={folio.editable}
                    />
                </div>

                <aside className="space-y-5">
                    <BillSummary
                        reservationId={reservation.id}
                        folio={folio}
                        methods={methods}
                        hasOpenShift={hasOpenShift}
                        canPay={
                            reservation.status !== 'batal' &&
                            reservation.status !== 'no_show'
                        }
                    />
                    <GuestForm
                        key={`${reservation.guest.name}|${reservation.guest.phone}`}
                        reservation={reservation}
                    />
                    <IdentityForm reservation={reservation} types={idTypes} />
                    <DetailsForm reservation={reservation} sources={sources} />
                </aside>
            </div>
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
        <li className="px-4 py-3 sm:px-5">
            <div className="flex flex-wrap items-center gap-3">
                <span className="flex size-12 shrink-0 -rotate-2 items-center justify-center rounded-[5px] bg-peri text-base font-semibold text-peri-ink shadow-note">
                    {stay.room}
                </span>
                <div className="min-w-0 flex-1">
                    <p className="font-medium">
                        {formatDate(stay.check_in)} –{' '}
                        {formatDate(stay.check_out)}
                    </p>
                    <p className="text-sm text-ink-soft">
                        {stay.type} · {stay.nights} malam · {rupiah(stay.rate)}{' '}
                        per malam
                    </p>
                </div>
                {stay.is_active ? (
                    <strong className="whitespace-nowrap">
                        {rupiah(stay.total)}
                    </strong>
                ) : (
                    <Badge tone="red">Dilepas</Badge>
                )}
            </div>

            {extendFrom && <ExtendForm stay={stay} today={extendFrom} />}

            {canReschedule && (
                <details className="mt-3" onToggle={revealDetails}>
                    <summary className="min-h-11 cursor-pointer list-none py-2 text-sm font-semibold text-action">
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
                        <p className="text-sm text-ink-soft">{nights} malam</p>
                        <Button
                            type="submit"
                            variant="secondary"
                            disabled={form.processing}
                        >
                            Simpan perubahan
                        </Button>
                    </form>
                </details>
            )}
        </li>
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
        <Panel id="detail-reservasi" title="Detail">
            <div className="p-4 sm:p-5">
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
                    <Button
                        type="submit"
                        variant="secondary"
                        disabled={form.processing}
                    >
                        Simpan detail
                    </Button>
                </form>
            </div>
        </Panel>
    );
}

function ExtendForm({ stay, today }: { stay: Stay; today: string }) {
    // Paling cepat: sehari setelah check-out lama, dan setelah hari ini.
    const earliest = addDays(
        stay.check_out > today ? stay.check_out : today,
        1,
    );
    const form = useForm({ check_out: earliest });

    const submit = async (e: FormEvent) => {
        e.preventDefault();
        const confirmed = await confirmAction({
            title: `Perpanjang sampai ${formatDate(form.data.check_out)}?`,
            text: `Malam tambahan ditagih ${rupiah(stay.rate)} per malam.`,
            confirmText: 'Perpanjang',
        });
        if (confirmed) {
            form.post(reservationRooms.extend.url(stay.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <details className="mt-3" onToggle={revealDetails}>
            <summary className="min-h-11 cursor-pointer list-none py-2 text-sm font-semibold text-action">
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
                <Button
                    type="submit"
                    variant="secondary"
                    disabled={form.processing}
                >
                    Perpanjang
                </Button>
            </form>
        </details>
    );
}

function GuestForm({ reservation }: { reservation: Reservation }) {
    const form = useForm({
        name: reservation.guest.name,
        phone: reservation.guest.phone ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(reservations.guest.url(reservation.id), {
            preserveScroll: true,
        });
    };

    return (
        <Panel id="tamu" title="Data tamu">
            <form onSubmit={submit} className="space-y-3 p-4 sm:p-5">
                <Field
                    label="Nama tamu"
                    htmlFor="guest_name"
                    error={form.errors.name}
                >
                    <Input
                        id="guest_name"
                        required
                        maxLength={120}
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                </Field>
                <Field
                    label="Nomor HP"
                    htmlFor="guest_phone"
                    error={form.errors.phone}
                    hint="Perubahan berlaku di semua reservasi tamu ini."
                >
                    <Input
                        id="guest_phone"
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
            onSuccess: unlessRejected(() =>
                form.setData((data) => ({ ...data, id_number: '' })),
            ),
        });
    };

    return (
        <Panel id="identitas" title="Identitas tamu">
            <div className="p-4 sm:p-5">
                <p className="text-sm text-ink-soft">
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
                    <Button
                        type="submit"
                        variant="secondary"
                        disabled={form.processing}
                    >
                        Simpan identitas
                    </Button>
                </form>
            </div>
        </Panel>
    );
}
