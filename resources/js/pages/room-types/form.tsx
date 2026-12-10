import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    Button,
    Card,
    Field,
    Input,
    LinkButton,
    PageHeader,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { digitsOnly, rupiah } from '@/lib/format';
import properties from '@/routes/properties';
import propertyRoomTypes from '@/routes/properties/room-types';
import roomTypeRoutes from '@/routes/room-types';

type RoomType = {
    id: number;
    name: string;
    capacity: number;
    base_rate: number;
};

export default function RoomTypeForm({
    property,
    roomType,
}: {
    property: { id: number; name: string };
    roomType: RoomType | null;
}) {
    const form = useForm({
        name: roomType?.name ?? '',
        capacity: String(roomType?.capacity ?? 2),
        base_rate: String(roomType?.base_rate ?? ''),
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (roomType) {
            form.put(roomTypeRoutes.update.url(roomType.id));
        } else {
            form.post(propertyRoomTypes.store.url(property.id));
        }
    };

    return (
        <AppLayout title={roomType ? 'Ubah tipe kamar' : 'Tambah tipe kamar'}>
            <PageHeader
                title={
                    roomType
                        ? `Ubah tipe ${roomType.name}`
                        : 'Tambah tipe kamar'
                }
                description={property.name}
            />
            <Card className="max-w-lg">
                <form onSubmit={submit} className="space-y-4">
                    <Field
                        label="Nama tipe"
                        htmlFor="name"
                        error={form.errors.name}
                    >
                        <Input
                            id="name"
                            required
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Kapasitas (orang)"
                        htmlFor="capacity"
                        error={form.errors.capacity}
                    >
                        <Input
                            id="capacity"
                            inputMode="numeric"
                            required
                            value={form.data.capacity}
                            onChange={(e) =>
                                form.setData(
                                    'capacity',
                                    digitsOnly(e.target.value),
                                )
                            }
                        />
                    </Field>
                    <Field
                        label="Harga dasar per malam (Rp)"
                        htmlFor="base_rate"
                        error={form.errors.base_rate}
                        hint={
                            form.data.base_rate
                                ? rupiah(form.data.base_rate)
                                : 'Tanpa titik atau koma.'
                        }
                    >
                        <Input
                            id="base_rate"
                            inputMode="numeric"
                            required
                            value={form.data.base_rate}
                            onChange={(e) =>
                                form.setData(
                                    'base_rate',
                                    digitsOnly(e.target.value),
                                )
                            }
                        />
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
            </Card>
        </AppLayout>
    );
}
