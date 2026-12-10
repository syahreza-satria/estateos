import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    Button,
    Card,
    Field,
    Input,
    LinkButton,
    PageHeader,
    Select,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import properties from '@/routes/properties';
import propertyRooms from '@/routes/properties/rooms';
import roomRoutes from '@/routes/rooms';
import type { Option } from '@/types';

type Room = {
    id: number;
    room_type_id: number;
    number: string;
    floor: number | null;
    status: string;
};

export default function RoomForm({
    property,
    room,
    roomTypes,
    statuses,
}: {
    property: { id: number; name: string };
    room: Room | null;
    roomTypes: { id: number; name: string }[];
    statuses: Option[];
}) {
    const form = useForm({
        room_type_id: String(room?.room_type_id ?? roomTypes[0]?.id ?? ''),
        number: room?.number ?? '',
        floor: room?.floor == null ? '' : String(room.floor),
        status: room?.status ?? 'siap',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (room) {
            form.put(roomRoutes.update.url(room.id));
        } else {
            form.post(propertyRooms.store.url(property.id));
        }
    };

    return (
        <AppLayout title={room ? 'Ubah kamar' : 'Tambah kamar'}>
            <PageHeader
                title={room ? `Ubah kamar ${room.number}` : 'Tambah kamar'}
                description={property.name}
            />
            <Card className="max-w-lg">
                {roomTypes.length === 0 ? (
                    <p className="text-stone-700">
                        Buat minimal satu tipe kamar sebelum menambah kamar.
                    </p>
                ) : (
                    <form onSubmit={submit} className="space-y-4">
                        <Field
                            label="Nomor kamar"
                            htmlFor="number"
                            error={form.errors.number}
                        >
                            <Input
                                id="number"
                                required
                                value={form.data.number}
                                onChange={(e) =>
                                    form.setData('number', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Tipe kamar"
                            htmlFor="room_type_id"
                            error={form.errors.room_type_id}
                        >
                            <Select
                                id="room_type_id"
                                value={form.data.room_type_id}
                                onChange={(e) =>
                                    form.setData('room_type_id', e.target.value)
                                }
                            >
                                {roomTypes.map((t) => (
                                    <option key={t.id} value={t.id}>
                                        {t.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field
                            label="Lantai"
                            htmlFor="floor"
                            error={form.errors.floor}
                        >
                            <Input
                                id="floor"
                                inputMode="numeric"
                                value={form.data.floor}
                                onChange={(e) =>
                                    form.setData('floor', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Status"
                            htmlFor="status"
                            error={form.errors.status}
                        >
                            <Select
                                id="status"
                                value={form.data.status}
                                onChange={(e) =>
                                    form.setData('status', e.target.value)
                                }
                            >
                                {statuses.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <div className="flex gap-2 pt-2">
                            <Button type="submit" disabled={form.processing}>
                                Simpan
                            </Button>
                            <LinkButton
                                variant="secondary"
                                href={properties.show(property.id)}
                            >
                                Batal
                            </LinkButton>
                        </div>
                    </form>
                )}
            </Card>
        </AppLayout>
    );
}
