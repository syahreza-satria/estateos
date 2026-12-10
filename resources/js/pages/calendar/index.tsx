import { Link, router, usePage } from '@inertiajs/react';
import { BookingSheet } from '@/components/booking-sheet';
import { DayList } from '@/components/day-list';
import { Rise } from '@/components/motion';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import {
    memo,
    useCallback,
    useLayoutEffect,
    useMemo,
    useRef,
    useState,
} from 'react';
import type { CSSProperties, MouseEvent } from 'react';
import { Button, Card, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import {
    addDays,
    addMonths,
    dayOfMonth,
    diffDays,
    formatDate,
    formatShort,
    isWeekend,
    monthLabel,
    weekday,
} from '@/lib/dates';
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
const WEEK_COL = '2.25rem'; // agar tujuh hari muat di layar HP

type View = 'hari' | 'minggu' | 'bulan';

const VIEWS: { value: View; label: string }[] = [
    { value: 'hari', label: 'Hari ini' },
    { value: 'minggu', label: 'Minggu ini' },
    { value: 'bulan', label: 'Bulan ini' },
];

export default function CalendarPage({
    view,
    start,
    days,
    today,
    rooms,
    stays,
    sources,
}: {
    view: View;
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

    const go = (newView: View, date: string) => {
        cancelSelection();
        router.get(
            calendar.url({ query: { view: newView, date } }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                only: ['view', 'start', 'days', 'today', 'rooms', 'stays'],
            },
        );
    };

    const step = (direction: 1 | -1) =>
        go(
            view,
            view === 'bulan'
                ? addMonths(start, direction)
                : addDays(start, direction * days),
        );

    const period =
        view === 'bulan'
            ? monthLabel(start)
            : view === 'minggu'
              ? `${formatShort(start)} – ${formatDate(addDays(start, 6))}`
              : `${weekday(start)}, ${formatDate(start)}`;

    // Di layar sempit, geser grid agar kolom hari ini langsung terlihat.
    const grid = useRef<HTMLDivElement>(null);
    useLayoutEffect(() => {
        const box = grid.current;
        if (!box) {
            return;
        }
        const column = box.querySelector<HTMLElement>('[data-today]');
        const rooms = box.querySelector<HTMLElement>('[data-room-head]');
        box.scrollLeft =
            column && rooms ? column.offsetLeft - rooms.offsetWidth : 0;
    }, [view, start]);

    const template = useMemo(() => {
        const column = view === 'minggu' ? WEEK_COL : DAY_COL;

        return {
            gridTemplateColumns: `${ROOM_COL} repeat(${days}, minmax(${column}, 1fr))`,
            minWidth: `calc(${ROOM_COL} + ${days} * ${column})`,
        };
    }, [view, days]);

    const selectedRoom = rooms.find((r) => r.id === selection?.roomId);

    return (
        <AppLayout title="Kalender" wide>
            <PageHeader
                title="Kalender kamar"
                description={
                    currentProperty
                        ? `${currentProperty.name} · ${period}`
                        : undefined
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <div
                            role="group"
                            aria-label="Rentang kalender"
                            className="inline-flex items-center gap-1 rounded-full border border-line bg-white p-1"
                        >
                            {VIEWS.map((v) => (
                                <Button
                                    key={v.value}
                                    variant={
                                        view === v.value ? 'primary' : 'ghost'
                                    }
                                    size="sm"
                                    aria-pressed={view === v.value}
                                    onClick={() => go(v.value, today)}
                                >
                                    {v.label}
                                </Button>
                            ))}
                        </div>
                        <div className="inline-flex items-center gap-1 rounded-full border border-line bg-white p-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                aria-label="Sebelumnya"
                                onClick={() => step(-1)}
                            >
                                <ChevronLeft
                                    aria-hidden="true"
                                    className="size-4"
                                />
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                aria-label="Berikutnya"
                                onClick={() => step(1)}
                            >
                                <ChevronRight
                                    aria-hidden="true"
                                    className="size-4"
                                />
                            </Button>
                        </div>
                    </div>
                }
            />

            {!currentProperty ? (
                <Card>
                    Anda belum ditugaskan ke properti mana pun. Hubungi owner.
                </Card>
            ) : rooms.length === 0 ? (
                <Card>Properti ini belum memiliki kamar.</Card>
            ) : view === 'hari' ? (
                <div className="overflow-hidden rounded-2xl border border-line bg-white">
                    <DayList
                        date={start}
                        today={today}
                        rooms={rooms}
                        stays={stays}
                        onBook={(room) => {
                            setSelection({
                                roomId: room.id,
                                from: start,
                                to: start,
                            });
                            setSheetOpen(true);
                        }}
                    />
                </div>
            ) : (
                <div className="overflow-hidden rounded-2xl border border-line bg-white">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-2.5">
                        <Legend />
                        <p className="text-xs text-ink-faint">
                            Ketuk malam pertama, lalu malam terakhir.
                        </p>
                    </div>
                    <div
                        ref={grid}
                        className="max-h-[calc(100dvh-17rem)] min-h-80 overflow-auto lg:max-h-[calc(100dvh-14rem)]"
                        onClick={onGridClick}
                        role="grid"
                        aria-label="Kalender kamar"
                    >
                        <div
                            className="sticky top-0 z-10 grid border-b border-line bg-white"
                            style={template}
                        >
                            <div
                                data-room-head
                                className="sticky left-0 z-20 flex items-end border-r border-line bg-white px-3 py-2 text-xs font-semibold text-ink-faint"
                            >
                                Kamar
                            </div>
                            {dates.map((d) => (
                                <div
                                    key={d}
                                    data-today={d === today || undefined}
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
                                template={template}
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
                    checkOut={addDays(selection.to, 1)}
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
    template,
    today,
    start,
    stays,
    selection,
}: {
    room: Room;
    dates: string[];
    template: CSSProperties;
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
            style={{ ...template, gridTemplateRows: '2.75rem' }}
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
