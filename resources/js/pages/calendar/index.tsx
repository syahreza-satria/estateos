import { Link, router, useForm, usePage } from '@inertiajs/react';
import { memo, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import type { FormEvent, MouseEvent } from 'react';
import {
    Button,
    Checkbox,
    Field,
    Input,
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

const ROOM_COL = '5.5rem';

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
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => go(addDays(start, -7))}
                        >
                            ← 7 hari
                        </Button>
                        <Button variant="secondary" onClick={() => go(today)}>
                            Hari ini
                        </Button>
                        <Button
                            variant="secondary"
                            onClick={() => go(addDays(start, 7))}
                        >
                            7 hari →
                        </Button>
                    </>
                }
            />

            {!currentProperty ? (
                <p className="rounded-xl border border-stone-200 bg-white p-6 text-stone-700">
                    Anda belum ditugaskan ke properti mana pun. Hubungi owner.
                </p>
            ) : rooms.length === 0 ? (
                <p className="rounded-xl border border-stone-200 bg-white p-6 text-stone-700">
                    Properti ini belum memiliki kamar.
                </p>
            ) : (
                <>
                    <Legend />
                    <div
                        className="max-h-[calc(100vh-16rem)] overflow-auto rounded-xl border border-stone-200 bg-white"
                        onClick={onGridClick}
                        role="grid"
                        aria-label="Kalender kamar"
                    >
                        <div
                            className="sticky top-0 z-10 grid border-b border-stone-200 bg-white"
                            style={{
                                gridTemplateColumns: `${ROOM_COL} repeat(${days}, minmax(2.75rem, 1fr))`,
                                minWidth: `calc(${ROOM_COL} + ${days} * 2.75rem)`,
                            }}
                        >
                            <div className="sticky left-0 z-20 border-r border-stone-200 bg-white px-2 py-2 text-xs font-medium text-stone-500">
                                Kamar
                            </div>
                            {dates.map((d) => (
                                <div
                                    key={d}
                                    className={cn(
                                        'border-r border-stone-100 py-1 text-center text-xs',
                                        isWeekend(d) && 'bg-stone-50',
                                        d === today &&
                                            'bg-emerald-50 font-semibold text-emerald-900',
                                    )}
                                >
                                    <div className="text-stone-500">
                                        {weekday(d)}
                                    </div>
                                    <div className="text-sm">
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
                    </div>
                </>
            )}

            {(selection || hint) && !sheetOpen && (
                <div
                    role="status"
                    className="fixed inset-x-3 bottom-20 z-30 flex flex-wrap items-center gap-2 rounded-xl bg-stone-900 p-3 text-sm text-white shadow-lg md:bottom-6 md:left-auto md:max-w-md"
                >
                    <p className="flex-1">
                        {hint ??
                            (selection && selectedRoom
                                ? `Kamar ${selectedRoom.number}, check-in ${formatShort(selection.from)}. Ketuk malam terakhir menginap.`
                                : '')}
                    </p>
                    {selection && selection.to === null && (
                        <Button
                            variant="secondary"
                            className="min-h-9"
                            onClick={completeOneNight}
                        >
                            1 malam saja
                        </Button>
                    )}
                    <Button
                        variant="ghost"
                        className="min-h-9 text-white hover:bg-stone-700"
                        onClick={cancelSelection}
                    >
                        Batal
                    </Button>
                </div>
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
            className="flex flex-wrap gap-3 text-xs text-stone-700"
            aria-label="Keterangan warna"
        >
            {items.map((s) => (
                <li key={s} className="flex items-center gap-1.5">
                    <span
                        className={cn(
                            'inline-block h-3 w-5 rounded border',
                            statusBlock[s],
                        )}
                    />
                    {statusLabel[s]}
                </li>
            ))}
            <li className="flex items-center gap-1.5">
                <span className="inline-block h-3 w-5 rounded border border-stone-300 bg-stone-200" />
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
            className="grid border-b border-stone-100"
            style={{
                gridTemplateColumns: `${ROOM_COL} repeat(${days}, minmax(2.75rem, 1fr))`,
                minWidth: `calc(${ROOM_COL} + ${days} * 2.75rem)`,
                gridTemplateRows: '2.75rem',
            }}
        >
            <div
                role="rowheader"
                className="sticky left-0 z-[5] flex flex-col justify-center border-r border-stone-200 bg-white px-2 leading-tight"
                style={{ gridColumn: 1, gridRow: 1 }}
            >
                <span className="text-sm font-semibold text-stone-900">
                    {room.number}
                </span>
                <span className="truncate text-[11px] text-stone-500">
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
                            'cursor-pointer border-r border-stone-100 hover:bg-emerald-50',
                            isWeekend(d) && 'bg-stone-50',
                            d === today && 'bg-emerald-50/60',
                            d < today && 'cursor-not-allowed',
                            repair &&
                                'cursor-not-allowed bg-stone-200 bg-[repeating-linear-gradient(135deg,transparent_0_6px,rgba(0,0,0,0.06)_6px_12px)]',
                            selected &&
                                'bg-emerald-200 ring-2 ring-emerald-700 ring-inset',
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
                            'relative z-[1] m-0.5 flex min-w-0 items-center overflow-hidden rounded-md border px-1.5 text-xs font-medium focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:outline-none',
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

    const closeRef = useRef(onClose);
    useEffect(() => {
        closeRef.current = onClose;
    });

    useEffect(() => {
        nameRef.current?.focus();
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
            className="fixed inset-0 z-40 flex items-end justify-center bg-stone-900/50 sm:items-center"
            role="dialog"
            aria-modal="true"
            aria-labelledby="booking-title"
        >
            <form
                onSubmit={submit}
                className="max-h-[92vh] w-full max-w-md space-y-4 overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:rounded-2xl"
            >
                <div>
                    <h2 id="booking-title" className="text-lg font-semibold">
                        Booking kamar {room.number}
                    </h2>
                    <p className="text-sm text-stone-600">
                        {room.type} · {rupiah(room.rate)} per malam
                    </p>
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
                <p className="-mt-2 text-sm text-stone-700">
                    {nights} malam · total kamar{' '}
                    <strong>{rupiah(room.rate * nights)}</strong>
                </p>
                {form.errors.room_id && (
                    <p
                        role="alert"
                        className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800"
                    >
                        {form.errors.room_id}
                    </p>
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
                    <Button variant="secondary" onClick={onClose}>
                        Batal
                    </Button>
                </div>
            </form>
        </div>
    );
}
