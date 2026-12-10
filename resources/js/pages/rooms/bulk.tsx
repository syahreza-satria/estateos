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
import roomsBulk from '@/routes/rooms-bulk';

const digits = (value: string) => value.replace(/\D/g, '');

export default function RoomBulk({
    property,
    roomTypes,
    maxRooms,
}: {
    property: { id: number; name: string };
    roomTypes: { id: number; name: string }[];
    maxRooms: number;
}) {
    const form = useForm({
        room_type_id: String(roomTypes[0]?.id ?? ''),
        from: '',
        to: '',
        floor: '',
    });
    const { from, to } = form.data;
    const count = from && to ? Number(to) - Number(from) + 1 : 0;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(roomsBulk.store.url(property.id));
    };

    return (
        <AppLayout title="Tambah banyak kamar">
            <PageHeader
                title="Tambah banyak kamar"
                description={property.name}
            />
            <Card className="max-w-lg">
                {roomTypes.length === 0 ? (
                    <p className="text-ink-soft">
                        Buat minimal satu tipe kamar sebelum menambah kamar.
                    </p>
                ) : (
                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid grid-cols-2 gap-3">
                            <Field
                                label="Nomor awal"
                                htmlFor="from"
                                error={form.errors.from}
                            >
                                <Input
                                    id="from"
                                    inputMode="numeric"
                                    placeholder="101"
                                    required
                                    value={from}
                                    onChange={(e) =>
                                        form.setData(
                                            'from',
                                            digits(e.target.value),
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Nomor akhir"
                                htmlFor="to"
                                error={form.errors.to}
                            >
                                <Input
                                    id="to"
                                    inputMode="numeric"
                                    placeholder="110"
                                    required
                                    value={to}
                                    onChange={(e) =>
                                        form.setData(
                                            'to',
                                            digits(e.target.value),
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        <p role="status" className="text-sm text-ink-soft">
                            {count > 0 && count <= maxRooms
                                ? `Akan dibuat ${count} kamar: ${Number(from)} sampai ${Number(to)}, status siap.`
                                : `Isi nomor awal dan akhir, maksimal ${maxRooms} kamar sekaligus.`}
                        </p>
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
                        <div className="flex gap-2 pt-2">
                            <Button type="submit" disabled={form.processing}>
                                Tambah kamar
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
