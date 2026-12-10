import { Link, router, usePage } from '@inertiajs/react';
import { confirmAction } from '@/lib/dialog';
import { Badge, Button, Card, LinkButton, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { rupiah } from '@/lib/format';
import properties from '@/routes/properties';
import propertyRoomTypes from '@/routes/properties/room-types';
import propertyRooms from '@/routes/properties/rooms';
import roomsBulk from '@/routes/rooms-bulk';
import roomTypeRoutes from '@/routes/room-types';
import roomRoutes from '@/routes/rooms';

type Property = {
    id: number;
    name: string;
    type: string;
    address: string | null;
    checkin_time: string;
    checkout_time: string;
    tax_percent: number;
    service_percent: number;
    price_includes_tax: boolean;
    discount_limit_percent: number;
    is_active: boolean;
};
type RoomType = {
    id: number;
    name: string;
    capacity: number;
    base_rate: number;
    rooms_count: number;
};
type Room = {
    id: number;
    number: string;
    floor: number | null;
    status: string;
    room_type: string;
};

const statusTone = {
    siap: 'green',
    terisi: 'amber',
    perbaikan: 'red',
} as const;

export default function PropertyShow({
    property,
    roomTypes,
    rooms,
}: {
    property: Property;
    roomTypes: RoomType[];
    rooms: Room[];
}) {
    const isOwner = usePage().props.auth.user?.is_owner;

    const remove = async (url: string, what: string) => {
        const confirmed = await confirmAction({
            title: `Hapus ${what}?`,
            confirmText: 'Hapus',
            danger: true,
        });
        if (confirmed) {
            router.delete(url, { preserveScroll: true });
        }
    };

    return (
        <AppLayout title={property.name}>
            <PageHeader
                title={property.name}
                description={`${property.type === 'hotel' ? 'Hotel' : 'Guesthouse'}${property.address ? ` · ${property.address}` : ''}`}
                actions={
                    isOwner && (
                        <LinkButton
                            variant="secondary"
                            href={properties.edit(property.id)}
                        >
                            Ubah properti
                        </LinkButton>
                    )
                }
            />

            <Card>
                <dl className="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                    <div>
                        <dt className="text-ink-faint">Check-in</dt>
                        <dd className="font-medium">{property.checkin_time}</dd>
                    </div>
                    <div>
                        <dt className="text-ink-faint">Check-out</dt>
                        <dd className="font-medium">
                            {property.checkout_time}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-ink-faint">Pajak</dt>
                        <dd className="font-medium">
                            {property.tax_percent}%{' '}
                            {property.price_includes_tax
                                ? '(sudah termasuk harga)'
                                : '(ditambahkan)'}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-ink-faint">Service</dt>
                        <dd className="font-medium">
                            {property.service_percent}%
                        </dd>
                    </div>
                </dl>
            </Card>

            <section aria-labelledby="tipe-kamar" className="space-y-3 pt-2">
                <div className="flex items-center justify-between">
                    <h2 id="tipe-kamar" className="text-base font-semibold">
                        Tipe kamar
                    </h2>
                    {isOwner && (
                        <LinkButton
                            variant="secondary"
                            href={propertyRoomTypes.create(property.id)}
                        >
                            Tambah tipe
                        </LinkButton>
                    )}
                </div>
                <Card className="overflow-x-auto p-0 sm:p-0">
                    <table className="w-full min-w-[32rem] text-left text-sm">
                        <thead className="border-b border-line bg-surface text-xs text-ink-faint">
                            <tr>
                                <th className="px-4 py-3 font-semibold">
                                    Nama
                                </th>
                                <th className="px-4 py-3 font-semibold">
                                    Kapasitas
                                </th>
                                <th className="px-4 py-3 font-semibold">
                                    Harga dasar
                                </th>
                                <th className="px-4 py-3 font-semibold">
                                    Kamar
                                </th>
                                {isOwner && (
                                    <th className="px-4 py-3">
                                        <span className="sr-only">Aksi</span>
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line-soft">
                            {roomTypes.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-6 text-ink-faint"
                                    >
                                        Belum ada tipe kamar.
                                    </td>
                                </tr>
                            )}
                            {roomTypes.map((t) => (
                                <tr key={t.id}>
                                    <td className="px-4 py-3 font-semibold">
                                        {t.name}
                                    </td>
                                    <td className="px-4 py-3">
                                        {t.capacity} orang
                                    </td>
                                    <td className="px-4 py-3">
                                        {rupiah(t.base_rate)}
                                    </td>
                                    <td className="px-4 py-3">
                                        {t.rooms_count}
                                    </td>
                                    {isOwner && (
                                        <td className="px-4 py-3 text-right whitespace-nowrap">
                                            <Link
                                                href={roomTypeRoutes.edit(t.id)}
                                                className="mr-3 font-medium text-action underline"
                                            >
                                                Ubah
                                            </Link>
                                            <Button
                                                variant="danger"
                                                size="sm"
                                                onClick={() =>
                                                    remove(
                                                        roomTypeRoutes.destroy.url(
                                                            t.id,
                                                        ),
                                                        `tipe ${t.name}`,
                                                    )
                                                }
                                            >
                                                Hapus
                                            </Button>
                                        </td>
                                    )}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Card>
            </section>

            <section aria-labelledby="kamar" className="space-y-3 pt-2">
                <div className="flex items-center justify-between">
                    <h2 id="kamar" className="text-base font-semibold">
                        Kamar ({rooms.length})
                    </h2>
                    {isOwner && (
                        <div className="flex gap-2">
                            <LinkButton
                                variant="secondary"
                                href={roomsBulk.create(property.id)}
                            >
                                Tambah banyak
                            </LinkButton>
                            <LinkButton
                                variant="secondary"
                                href={propertyRooms.create(property.id)}
                            >
                                Tambah kamar
                            </LinkButton>
                        </div>
                    )}
                </div>
                <Card className="overflow-x-auto p-0 sm:p-0">
                    <table className="w-full min-w-[32rem] text-left text-sm">
                        <thead className="border-b border-line bg-surface text-xs text-ink-faint">
                            <tr>
                                <th className="px-4 py-3 font-semibold">
                                    Nomor
                                </th>
                                <th className="px-4 py-3 font-semibold">
                                    Lantai
                                </th>
                                <th className="px-4 py-3 font-semibold">
                                    Tipe
                                </th>
                                <th className="px-4 py-3 font-semibold">
                                    Status
                                </th>
                                {isOwner && (
                                    <th className="px-4 py-3">
                                        <span className="sr-only">Aksi</span>
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-line-soft">
                            {rooms.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-6 text-ink-faint"
                                    >
                                        Belum ada kamar.
                                    </td>
                                </tr>
                            )}
                            {rooms.map((r) => (
                                <tr key={r.id}>
                                    <td className="px-4 py-3 font-semibold">
                                        {r.number}
                                    </td>
                                    <td className="px-4 py-3">
                                        {r.floor ?? '-'}
                                    </td>
                                    <td className="px-4 py-3">{r.room_type}</td>
                                    <td className="px-4 py-3">
                                        <Badge
                                            tone={
                                                statusTone[
                                                    r.status as keyof typeof statusTone
                                                ] ?? 'stone'
                                            }
                                        >
                                            {r.status.charAt(0).toUpperCase() +
                                                r.status.slice(1)}
                                        </Badge>
                                    </td>
                                    {isOwner && (
                                        <td className="px-4 py-3 text-right whitespace-nowrap">
                                            <Link
                                                href={roomRoutes.edit(r.id)}
                                                className="mr-3 font-medium text-action underline"
                                            >
                                                Ubah
                                            </Link>
                                            <Button
                                                variant="danger"
                                                size="sm"
                                                onClick={() =>
                                                    remove(
                                                        roomRoutes.destroy.url(
                                                            r.id,
                                                        ),
                                                        `kamar ${r.number}`,
                                                    )
                                                }
                                            >
                                                Hapus
                                            </Button>
                                        </td>
                                    )}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Card>
            </section>
        </AppLayout>
    );
}
