import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui';
import { formatShort } from '@/lib/dates';
import type { StatusValue } from '@/lib/reservation';
import { statusBlock } from '@/lib/reservation';
import { cn } from '@/lib/utils';
import reservations from '@/routes/reservations';

type Room = { id: number; number: string; status: string; type: string };
type Stay = {
    id: number;
    reservation_id: number;
    room_id: number;
    check_in: string;
    check_out: string;
    status: StatusValue;
    guest: string;
};

/** Keterangan satu tamu pada tanggal yang dilihat. */
function describe(stay: Stay, date: string): string {
    if (stay.check_out <= date) {
        if (stay.status === 'check_out') {
            return 'Sudah check-out';
        }

        return stay.check_out < date
            ? `Belum check-out sejak ${formatShort(stay.check_out)}`
            : 'Pulang hari ini';
    }

    if (stay.status === 'check_out') {
        return 'Sudah check-out';
    }

    if (stay.status === 'menginap') {
        return `Menginap sampai ${formatShort(stay.check_out)}`;
    }

    const arrival = stay.check_in === date ? 'Datang' : 'Dipesan';
    const note = stay.status === 'tentatif' ? ', tentatif' : '';

    return `${arrival} sampai ${formatShort(stay.check_out)}${note}`;
}

/** Tampilan "Hari ini": satu baris per kamar. */
export function DayList<R extends Room>({
    date,
    today,
    rooms,
    stays,
    onBook,
}: {
    date: string;
    today: string;
    rooms: R[];
    stays: Stay[];
    onBook: (room: R) => void;
}) {
    return (
        <ul
            aria-label="Status kamar pada tanggal ini"
            className="gap-0 xl:columns-2 xl:[column-rule:1px_solid_var(--color-line)]"
        >
            {rooms.map((room) => {
                const mine = stays
                    .filter((s) => s.room_id === room.id)
                    .sort((a, b) => a.check_in.localeCompare(b.check_in));
                const repair = room.status === 'perbaikan';
                // Kamar kosong malam itu bila tidak ada tamu yang tidur di sana.
                const free = !mine.some(
                    (s) => s.check_in <= date && s.check_out > date,
                );

                return (
                    <li
                        key={room.id}
                        className="flex break-inside-avoid items-center gap-3 border-b border-line-soft px-4 py-2"
                    >
                        <div className="w-16 shrink-0 leading-tight">
                            <p className="font-semibold">{room.number}</p>
                            <p className="truncate text-xs text-ink-faint">
                                {room.type}
                            </p>
                        </div>
                        <div className="flex min-w-0 flex-1 flex-col gap-1">
                            {mine.map((s) => (
                                <Link
                                    key={s.id}
                                    href={reservations.show(s.reservation_id)}
                                    className={cn(
                                        'flex min-h-11 flex-col justify-center rounded-[5px] px-3 py-1 text-sm shadow-note sm:flex-row sm:items-center sm:justify-between sm:gap-3',
                                        statusBlock[s.status],
                                    )}
                                >
                                    <span className="truncate font-semibold">
                                        {s.guest}
                                    </span>
                                    <span className="text-xs">
                                        {describe(s, date)}
                                    </span>
                                </Link>
                            ))}
                            {free && (
                                <div className="flex min-h-11 items-center justify-between gap-3">
                                    <span className="text-sm text-ink-faint">
                                        {repair ? 'Perbaikan' : 'Kosong'}
                                    </span>
                                    {!repair && date >= today && (
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            aria-label={`Booking kamar ${room.number}`}
                                            onClick={() => onBook(room)}
                                        >
                                            Booking
                                        </Button>
                                    )}
                                </div>
                            )}
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
