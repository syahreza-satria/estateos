import { Link, router } from '@inertiajs/react';
import { Badge, Button, Card, PageHeader, textLink } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { confirmAction } from '@/lib/dialog';
import { cn } from '@/lib/utils';
import reservations from '@/routes/reservations';
import roomBoard from '@/routes/room-board';

type State = 'kosong' | 'datang' | 'terisi' | 'perbaikan';
type Room = {
    id: number;
    number: string;
    floor: number | null;
    type: string;
    state: State;
    guest: string | null;
    reservation_id: number | null;
    departing: boolean;
    arriving: boolean;
    upcoming: number;
};

const states: Record<State, { label: string; note: string }> = {
    kosong: { label: 'Kosong', note: 'bg-white border border-line' },
    datang: { label: 'Dipesan malam ini', note: 'bg-peri text-peri-ink' },
    terisi: { label: 'Terisi', note: 'bg-teal text-teal-ink' },
    perbaikan: { label: 'Perbaikan', note: 'repair-hatch text-mist-ink' },
};

export default function RoomBoard({ rooms }: { rooms: Room[] }) {
    const floors = [...new Set(rooms.map((r) => r.floor))];

    const setRepair = async (room: Room, repair: boolean) => {
        const confirmed = await confirmAction({
            title: repair
                ? `Tandai kamar ${room.number} perbaikan?`
                : `Kamar ${room.number} sudah siap?`,
            text: repair
                ? `Kamar tidak bisa dipesan selama perbaikan.${
                      room.upcoming > 0
                          ? ` Ada ${room.upcoming} booking di kamar ini yang perlu dipindahkan.`
                          : ''
                  }`
                : 'Kamar bisa dipesan lagi.',
            confirmText: repair ? 'Tandai perbaikan' : 'Siap dipakai',
        });

        if (confirmed) {
            router.put(
                roomBoard.update.url(room.id),
                { repair },
                { preserveScroll: true },
            );
        }
    };

    return (
        <AppLayout title="Status kamar" wide>
            <PageHeader
                title="Status kamar"
                description={(Object.keys(states) as State[]).map((key) => (
                    <span key={key} className="flex items-center gap-1.5">
                        <span
                            aria-hidden="true"
                            className={cn('size-3 rounded', states[key].note)}
                        />
                        {states[key].label}{' '}
                        {rooms.filter((r) => r.state === key).length}
                    </span>
                ))}
            />

            {rooms.length === 0 && (
                <Card>
                    <p className="text-ink-soft">Belum ada kamar.</p>
                </Card>
            )}

            {floors.map((floor) => (
                <section key={floor ?? 'tanpa'} className="space-y-2">
                    <h2 className="text-base font-semibold">
                        {floor === null ? 'Tanpa lantai' : `Lantai ${floor}`}
                    </h2>
                    <ul className="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6">
                        {rooms
                            .filter((r) => r.floor === floor)
                            .map((room) => (
                                <li
                                    key={room.id}
                                    className={cn(
                                        'flex min-h-36 flex-col rounded-[5px] p-3 text-sm shadow-note',
                                        states[room.state].note,
                                    )}
                                >
                                    <div className="flex items-baseline justify-between gap-2">
                                        <span className="text-lg font-semibold">
                                            {room.number}
                                        </span>
                                        <span className="text-xs">
                                            {room.type}
                                        </span>
                                    </div>
                                    <p className="font-medium">
                                        {states[room.state].label}
                                    </p>
                                    {room.guest && room.reservation_id && (
                                        <Link
                                            href={reservations.show(
                                                room.reservation_id,
                                            )}
                                            className="truncate underline"
                                        >
                                            {room.guest}
                                        </Link>
                                    )}
                                    <div className="mt-1 flex flex-wrap gap-1">
                                        {room.departing && (
                                            <Badge tone="amber">
                                                Pulang hari ini
                                            </Badge>
                                        )}
                                        {room.arriving &&
                                            room.state === 'terisi' && (
                                                <Badge tone="blue">
                                                    Ada kedatangan
                                                </Badge>
                                            )}
                                    </div>
                                    {room.state !== 'terisi' && (
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            className="mt-auto self-start"
                                            onClick={() =>
                                                setRepair(
                                                    room,
                                                    room.state !== 'perbaikan',
                                                )
                                            }
                                        >
                                            {room.state === 'perbaikan'
                                                ? 'Siap dipakai'
                                                : 'Perbaikan'}
                                        </Button>
                                    )}
                                </li>
                            ))}
                    </ul>
                </section>
            ))}

            <p className="text-sm text-ink-faint">
                Booking per tanggal dilihat di{' '}
                <Link href="/calendar" className={textLink}>
                    Kalender
                </Link>
                .
            </p>
        </AppLayout>
    );
}
