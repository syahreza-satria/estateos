import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Rise } from '@/components/motion';
import { gsap, reducedMotion, useGSAP } from '@/lib/motion';
import { ChevronLeft, ChevronRight, X } from 'lucide-react';
import { memo, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import type { FormEvent, MouseEvent } from 'react';
import {
    Button,
    Card,
    Checkbox,
    Field,
    Input,
    Notice,
    PageHeader,
    Select,
    Textarea,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import {
    addDays,
    dayOfMonth,
    diffDays,
    formatDate,
    formatShort,
    isWeekend,
    monthLabel,
    weekday,
} from '@/lib/dates';
import { rupiah } from '@/lib/format';
import type { Source, StatusValue } from '@/lib/reservation';
import { statusBlock, statusLabel } from '@/lib/reservation';
import { cn } from '@/lib/utils';
import { calendar } from '@/routes';
import reservations from '@/routes/reservations';

type Room = {
    id: number;
    number: string;
    floor: number | null;
    status: string;
    type: string;
    rate: number;
};
type Stay = {
    id: number;
    reservation_id: number;
    room_id: number;
    check_in: string;
    check_out: string;
    status: StatusValue;
    guest: string;
    source: string;
};
type Selection = { roomId: number; from: string; to: string | null };

const ROOM_COL = '6rem';
const DAY_COL = '3rem';

export default function CalendarPage({
    start,
    days,
    today,
    rooms,
    stays,
    sources,
}: {
    start: string;
    days: number;
    today: string;
    rooms: Room[];
    stays: Stay[];
    sources: Source[];
}) {
    const { currentProperty } = usePage().props;
    const [selection, setSelection] = useState<Selection | null>(null);
    const [sheetOpen, setSheetOpen] = useState(false);

    const dates = useMemo(
        () => Array.from({ length: days }, (_, i) => addDays(start, i)),
        [start, days],
    );

    // Malam yang sudah terisi per kamar, untuk mencegah pilihan menimpa blok yang ada.
    const occupied = useMemo(() => {
        const map = new Map<number, Set<string>>();
        for (const s of stays) {
            const set = map.get(s.room_id) ?? new Set<string>();
            for (let d = s.check_in; d < s.check_out; d = addDays(d, 1)) {
                set.add(d);
            }
            map.set(s.room_id, set);
        }

        return map;
    }, [stays]);

    const staysByRoom = useMemo(() => {
        const map = new Map<number, Stay[]>();
        for (const s of stays) {
            map.set(s.room_id, [...(map.get(s.room_id) ?? []), s]);
        }

        return map;
    }, [stays]);

    const [hint, setHint] = useState<string | null>(null);

    const onGridClick = useCallback(
        (e: MouseEvent<HTMLDivElement>) => {
            const cell = (e.target as HTMLElement).closest<HTMLElement>(
                '[data-cell]',
            );
            if (!cell) {
                return;
            }
            const roomId = Number(cell.dataset.room);
            const date = cell.dataset.date as string;
            const room = rooms.find((r) => r.id === roomId);
            if (!room || room.status === 'perbaikan') {
                setHint(`Kamar ${room?.number ?? ''} sedang dalam perbaikan.`);

                return;
            }
            if (date < today) {
                setHint('Tanggal sudah lewat.');

                return;
            }
            setHint(null);

            // Ketukan pertama: tentukan check-in. Ketukan kedua di kamar yang sama: malam terakhir.
            if (
                !selection ||
                selection.to !== null ||
                selection.roomId !== roomId
            ) {
                setSelection({ roomId, from: date, to: null });

                return;
            }
            const [first, last] =
                date < selection.from
                    ? [date, selection.from]
                    : [selection.from, date];
            const taken = occupied.get(roomId);
            for (let d = first; d <= last; d = addDays(d, 1)) {
                if (taken?.has(d)) {
                    setHint(
                        `Kamar ${room.number} sudah terisi pada ${formatShort(d)}. Pilih rentang lain.`,
                    );
                    setSelection({ roomId, from: date, to: null });

                    return;
                }
            }
            setSelection({ roomId, from: first, to: last });
            setSheetOpen(true);
        },
        [rooms, today, occupied, selection],
    );

    const completeOneNight = () => {
        if (selection && selection.to === null) {
            setSelection({ ...selection, to: selection.from });
            setSheetOpen(true);
        }
    };

    const cancelSelection = () => {
        setSelection(null);
        setSheetOpen(false);
        setHint(null);
    };

    const go = (newStart: string) =>
        router.get(
            calendar.url({ query: { start: newStart } }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                only: ['start', 'days', 'today', 'rooms', 'stays'],
            },
        );

    const selectedRoom = rooms.find((r) => r.id === selection?.roomId);

    return (
        <AppLayout title="Kalender" wide>
            <PageHeader
                title="Kalender kamar"
                description={
                    currentProperty
                        ? `${currentProperty.name} · ${monthLabel(start)}`
                        : undefined
                }
                actions={
                    <div className="inline-flex items-center gap-1 rounded-full border border-line bg-white p-1">
                        <Button
                            variant="ghost"
                            size="sm"
                            aria-label="Mundur 7 hari"
                            onClick={() => go(addDays(start, -7))}
                        >
                            <ChevronLeft
                                aria-hidden="true"
                                className="size-4"
                            />
                            7 hari
                        </Button>
                        <Button size="sm" onClick={() => go(today)}>
                            Hari ini
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            aria-label="Maju 7 hari"
                            onClick={() => go(addDays(start, 7))}
                        >
                            7 hari
                            <ChevronRight
                                aria-hidden="true"
                                className="size-4"
                            />
                        </Button>
                    </div>
                }
            />

            {!currentProperty ? (
                <Card>
                    Anda belum ditugaskan ke properti mana pun. Hubungi owner.
                </Card>
            ) : rooms.length === 0 ? (
                <Card>Properti ini belum memiliki kamar.</Card>
            ) : (
                <div className="overflow-hidden rounded-2xl border border-line bg-white">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-2.5">
                        <Legend />
                        <p className="text-xs text-ink-faint">
                            Ketuk malam pertama, lalu malam terakhir.
                        </p>
                    </div>
                    <div
                        className="max-h-[calc(100dvh-17rem)] min-h-80 overflow-auto lg:max-h-[calc(100dvh-14rem)]"
                        onClick={onGridClick}
                        role="grid"
                        aria-label="Kalender kamar"
                    >
                        <div
                            className="sticky top-0 z-10 grid border-b border-line bg-white"
                            style={{
                                gridTemplateColumns: `${ROOM_COL} repeat(${days}, minmax(${DAY_COL}, 1fr))`,
                                minWidth: `calc(${ROOM_COL} + ${days} * ${DAY_COL})`,
                            }}
                        >
                            <div className="sticky left-0 z-20 flex items-end border-r border-line bg-white px-3 py-2 text-xs font-semibold text-ink-faint">
                                Kamar
                            </div>
                            {dates.map((d) => (
                                <div
                                    key={d}
                                    className={cn(
                                        'border-r border-line-soft py-1.5 text-center',
                                        isWeekend(d) && 'bg-surface',
                                    )}
                                >
                                    <div className="text-[0.6875rem] text-ink-faint">
                                        {weekday(d)}
                                    </div>
                                    <div
                                        className={cn(
                                            'mx-auto flex size-7 items-center justify-center rounded-full text-sm font-medium',
                                            d === today && 'bg-ink text-white',
                                        )}
                                    >
                                        {dayOfMonth(d)}
                                    </div>
                                </div>
                            ))}
                        </div>

                        {rooms.map((room) => (
                            <RoomRow
                                key={room.id}
                                room={room}
                                dates={dates}
                                today={today}
                                start={start}
                                stays={staysByRoom.get(room.id) ?? EMPTY}
                                selection={
                                    selection?.roomId === room.id
                                        ? selection
                                        : null
                                }
                            />
                        ))}
                        {/* Ruang agar baris terbawah bisa digeser ke atas kotak petunjuk. */}
                        {(selection || hint) && (
                            <div aria-hidden="true" className="h-24" />
                        )}
                    </div>
                </div>
            )}

            {(selection || hint) && !sheetOpen && (
                <Rise
                    role="status"
                    className="fixed inset-x-3 bottom-20 z-30 flex flex-wrap items-center gap-2 rounded-2xl bg-ink p-3 pl-4 text-sm text-white shadow-pop lg:right-8 lg:bottom-8 lg:left-auto lg:max-w-lg"
                >
                    <p className="min-w-40 flex-1">
                        {hint ??
                            (selection && selectedRoom
                                ? `Kamar ${selectedRoom.number}, check-in ${formatShort(selection.from)}. Ketuk malam terakhir menginap.`
                                : '')}
                    </p>
                    {selection && selection.to === null && (
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={completeOneNight}
                        >
                            1 malam saja
                        </Button>
                    )}
                    <Button
                        variant="ghost"
                        size="sm"
                        className="text-white hover:bg-white/15 hover:text-white"
                        onClick={cancelSelection}
                    >
                        Batal
                    </Button>
                </Rise>
            )}

            {sheetOpen && selection && selection.to && selectedRoom && (
                <BookingSheet
                    room={selectedRoom}
                    checkIn={selection.from}
                    lastNight={selection.to}
                    today={today}
                    sources={sources}
                    onClose={cancelSelection}
                />
            )}
        </AppLayout>
    );
}

const EMPTY: Stay[] = [];

function Legend() {
    const items: StatusValue[] = [
        'tentatif',
        'terkonfirmasi',
        'menginap',
        'check_out',
    ];

    return (
        <ul
            className="flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-ink-soft"
            aria-label="Keterangan warna"
        >
            {items.map((s) => (
                <li key={s} className="flex items-center gap-1.5">
                    <span
                        className={cn(
                            'inline-block size-3.5 rounded-[3px] shadow-note',
                            statusBlock[s],
                        )}
                    />
                    {statusLabel[s]}
                </li>
            ))}
            <li className="flex items-center gap-1.5">
                <span className="inline-block size-3.5 rounded-[3px] border border-line-strong repair-hatch" />
                Perbaikan
            </li>
        </ul>
    );
}

const RoomRow = memo(function RoomRow({
    room,
    dates,
    today,
    start,
    stays,
    selection,
}: {
    room: Room;
    dates: string[];
    today: string;
    start: string;
    stays: Stay[];
    selection: Selection | null;
}) {
    const days = dates.length;
    const repair = room.status === 'perbaikan';
    const selFrom = selection?.from;
    const selTo = selection?.to ?? selection?.from;

    return (
        <div
            role="row"
            className="grid border-b border-line-soft"
            style={{
                gridTemplateColumns: `${ROOM_COL} repeat(${days}, minmax(${DAY_COL}, 1fr))`,
                minWidth: `calc(${ROOM_COL} + ${days} * ${DAY_COL})`,
                gridTemplateRows: '2.75rem',
            }}
        >
            <div
                role="rowheader"
                className="sticky left-0 z-[5] flex flex-col justify-center border-r border-line bg-white px-3 leading-tight"
                style={{ gridColumn: 1, gridRow: 1 }}
            >
                <span className="text-sm font-semibold">{room.number}</span>
                <span className="truncate text-[0.6875rem] text-ink-faint">
                    {room.type}
                </span>
            </div>

            {dates.map((d, i) => {
                const selected = selFrom && selTo && d >= selFrom && d <= selTo;

                return (
                    <div
                        key={d}
                        role="gridcell"
                        data-cell
                        data-room={room.id}
                        data-date={d}
                        aria-label={`Kamar ${room.number}, ${formatDate(d)}`}
                        className={cn(
                            'cursor-pointer border-r border-line-soft hover:bg-peri/50',
                            isWeekend(d) && 'bg-surface',
                            d === today && 'bg-lemon-soft/50',
                            d < today && 'cursor-not-allowed',
                            repair && 'cursor-not-allowed repair-hatch',
                            selected &&
                                'bg-lemon-soft ring-2 ring-ink ring-inset',
                        )}
                        style={{ gridColumn: i + 2, gridRow: 1 }}
                    />
                );
            })}

            {stays.map((s) => {
                const from = Math.max(0, diffDays(start, s.check_in));
                const to = Math.min(days, diffDays(start, s.check_out));
                if (to <= from) {
                    return null;
                }

                return (
                    <Link
                        key={s.id}
                        href={reservations.show(s.reservation_id)}
                        className={cn(
                            'relative z-[1] mx-0.5 my-1 flex min-w-0 items-center overflow-hidden rounded-[4px] px-2 text-xs font-semibold shadow-note transition-transform hover:-translate-y-0.5 hover:-rotate-1',
                            statusBlock[s.status],
                        )}
                        style={{
                            gridColumn: `${from + 2} / ${to + 2}`,
                            gridRow: 1,
                        }}
                        title={`${s.guest} · ${statusLabel[s.status]} · ${formatShort(s.check_in)} – ${formatShort(s.check_out)}`}
                    >
                        <span className="truncate">{s.guest}</span>
                    </Link>
                );
            })}
        </div>
    );
});

function BookingSheet({
    room,
    checkIn,
    lastNight,
    today,
    sources,
    onClose,
}: {
    room: Room;
    checkIn: string;
    lastNight: string;
    today: string;
    sources: Source[];
    onClose: () => void;
}) {
    const form = useForm({
        room_id: room.id,
        check_in: checkIn,
        check_out: addDays(lastNight, 1),
        guest_name: '',
        guest_phone: '',
        source: 'walk_in',
        ota_ref: '',
        adults: '1',
        notes: '',
    });
    const [showNotes, setShowNotes] = useState(false);
    const nameRef = useRef<HTMLInputElement>(null);

    const overlayRef = useRef<HTMLDivElement>(null);
    const panelRef = useRef<HTMLFormElement>(null);

    // Dari kanan di layar lebar, dari bawah di HP.
    const offscreen = () =>
        window.matchMedia('(min-width: 640px)').matches ? { x: 48 } : { y: 48 };

    const { contextSafe } = useGSAP(() => {
        if (reducedMotion()) {
            return;
        }
        const timing = { duration: 0.25, ease: 'power2.out' };
        gsap.from(overlayRef.current, { opacity: 0, ...timing });
        gsap.from(panelRef.current, {
            ...offscreen(),
            ...timing,
            clearProps: 'transform',
        });
    });

    const close = contextSafe(() => {
        if (reducedMotion()) {
            onClose();

            return;
        }
        const timing = { duration: 0.18, ease: 'power2.in' };
        gsap.to(panelRef.current, { ...offscreen(), ...timing });
        gsap.to(overlayRef.current, {
            opacity: 0,
            ...timing,
            onComplete: onClose,
        });
    });

    const closeRef = useRef(close);
    useEffect(() => {
        closeRef.current = close;
    });

    useEffect(() => {
        nameRef.current?.focus({ preventScroll: true });
        const onKey = (e: KeyboardEvent) =>
            e.key === 'Escape' && closeRef.current();
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const nights = Math.max(
        0,
        diffDays(form.data.check_in, form.data.check_out),
    );
    const isOta =
        sources.find((s) => s.value === form.data.source)?.ota ?? false;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(reservations.store.url(), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <div
            ref={overlayRef}
            className="fixed inset-0 z-40 flex items-end justify-center bg-ink/30 sm:items-stretch sm:justify-end"
            role="dialog"
            aria-modal="true"
            aria-labelledby="booking-title"
        >
            <form
                ref={panelRef}
                onSubmit={submit}
                className="max-h-[92dvh] w-full max-w-md space-y-4 overflow-y-auto rounded-t-3xl bg-white p-5 shadow-pop sm:max-h-none sm:rounded-none sm:rounded-l-3xl sm:p-6"
            >
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="booking-title" className="text-xl font-medium">
                            Booking kamar {room.number}
                        </h2>
                        <p className="text-sm text-ink-soft">
                            {room.type} · {rupiah(room.rate)} per malam
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        aria-label="Tutup"
                        onClick={close}
                    >
                        <X aria-hidden="true" className="size-4" />
                    </Button>
                </div>

                <div className="grid grid-cols-2 gap-3">
                    <Field
                        label="Check-in"
                        htmlFor="check_in"
                        error={form.errors.check_in}
                    >
                        <Input
                            id="check_in"
                            type="date"
                            min={today}
                            required
                            value={form.data.check_in}
                            onChange={(e) =>
                                form.setData('check_in', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Check-out"
                        htmlFor="check_out"
                        error={form.errors.check_out}
                    >
                        <Input
                            id="check_out"
                            type="date"
                            min={addDays(form.data.check_in, 1)}
                            required
                            value={form.data.check_out}
                            onChange={(e) =>
                                form.setData('check_out', e.target.value)
                            }
                        />
                    </Field>
                </div>
                <p className="-mt-2 text-sm text-ink-soft">
                    {nights} malam · total kamar{' '}
                    <strong>{rupiah(room.rate * nights)}</strong>
                </p>
                {form.errors.room_id && (
                    <Notice tone="danger" role="alert">
                        {form.errors.room_id}
                    </Notice>
                )}

                <Field
                    label="Nama tamu"
                    htmlFor="guest_name"
                    error={form.errors.guest_name}
                >
                    <Input
                        id="guest_name"
                        ref={nameRef}
                        required
                        autoComplete="off"
                        value={form.data.guest_name}
                        onChange={(e) =>
                            form.setData('guest_name', e.target.value)
                        }
                    />
                </Field>
                <Field
                    label="Nomor HP"
                    htmlFor="guest_phone"
                    error={form.errors.guest_phone}
                >
                    <Input
                        id="guest_phone"
                        type="tel"
                        inputMode="tel"
                        autoComplete="off"
                        value={form.data.guest_phone}
                        onChange={(e) =>
                            form.setData('guest_phone', e.target.value)
                        }
                    />
                </Field>
                <div className="grid grid-cols-2 gap-3">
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
                    <Field
                        label="Jumlah tamu"
                        htmlFor="adults"
                        error={form.errors.adults}
                    >
                        <Input
                            id="adults"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={20}
                            required
                            value={form.data.adults}
                            onChange={(e) =>
                                form.setData('adults', e.target.value)
                            }
                        />
                    </Field>
                </div>
                {isOta && (
                    <Field
                        label="Nomor booking OTA"
                        htmlFor="ota_ref"
                        error={form.errors.ota_ref}
                    >
                        <Input
                            id="ota_ref"
                            required
                            autoComplete="off"
                            value={form.data.ota_ref}
                            onChange={(e) =>
                                form.setData('ota_ref', e.target.value)
                            }
                        />
                    </Field>
                )}
                {showNotes ? (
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
                ) : (
                    <Checkbox
                        id="show-notes"
                        label="Tambah catatan"
                        checked={false}
                        onChange={() => setShowNotes(true)}
                    />
                )}

                <div className="flex gap-2 pt-1">
                    <Button
                        type="submit"
                        className="flex-1"
                        disabled={form.processing}
                    >
                        {form.processing ? 'Menyimpan…' : 'Simpan booking'}
                    </Button>
                    <Button variant="secondary" onClick={close}>
                        Batal
                    </Button>
                </div>
            </form>
        </div>
    );
}
