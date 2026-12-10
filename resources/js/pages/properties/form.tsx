import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    Button,
    Card,
    Checkbox,
    Field,
    Input,
    LinkButton,
    PageHeader,
    Select,
    Textarea,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import properties from '@/routes/properties';
import type { Option } from '@/types';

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

export default function PropertyForm({
    property,
    types,
}: {
    property: Property | null;
    types: Option[];
}) {
    const form = useForm({
        name: property?.name ?? '',
        type: property?.type ?? 'guesthouse',
        address: property?.address ?? '',
        checkin_time: property?.checkin_time ?? '14:00',
        checkout_time: property?.checkout_time ?? '12:00',
        tax_percent: String(property?.tax_percent ?? 0),
        service_percent: String(property?.service_percent ?? 0),
        price_includes_tax: property?.price_includes_tax ?? true,
        discount_limit_percent: String(property?.discount_limit_percent ?? 5),
        is_active: property?.is_active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (property) {
            form.put(properties.update.url(property.id));
        } else {
            form.post(properties.store.url());
        }
    };

    const cancel = property ? properties.show(property.id) : properties.index();

    return (
        <AppLayout title={property ? 'Ubah properti' : 'Tambah properti'}>
            <PageHeader
                title={property ? `Ubah ${property.name}` : 'Tambah properti'}
            />
            <Card className="max-w-2xl">
                <form onSubmit={submit} className="space-y-4">
                    <Field
                        label="Nama properti"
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
                        label="Jenis"
                        htmlFor="type"
                        error={form.errors.type}
                    >
                        <Select
                            id="type"
                            value={form.data.type}
                            onChange={(e) =>
                                form.setData('type', e.target.value)
                            }
                        >
                            {types.map((t) => (
                                <option key={t.value} value={t.value}>
                                    {t.label}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field
                        label="Alamat"
                        htmlFor="address"
                        error={form.errors.address}
                    >
                        <Textarea
                            id="address"
                            value={form.data.address}
                            onChange={(e) =>
                                form.setData('address', e.target.value)
                            }
                        />
                    </Field>
                    <div className="grid grid-cols-2 gap-4">
                        <Field
                            label="Jam check-in"
                            htmlFor="checkin_time"
                            error={form.errors.checkin_time}
                        >
                            <Input
                                id="checkin_time"
                                type="time"
                                required
                                value={form.data.checkin_time}
                                onChange={(e) =>
                                    form.setData('checkin_time', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Jam check-out"
                            htmlFor="checkout_time"
                            error={form.errors.checkout_time}
                        >
                            <Input
                                id="checkout_time"
                                type="time"
                                required
                                value={form.data.checkout_time}
                                onChange={(e) =>
                                    form.setData(
                                        'checkout_time',
                                        e.target.value,
                                    )
                                }
                            />
                        </Field>
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <Field
                            label="Pajak (%)"
                            htmlFor="tax_percent"
                            error={form.errors.tax_percent}
                        >
                            <Input
                                id="tax_percent"
                                inputMode="decimal"
                                required
                                value={form.data.tax_percent}
                                onChange={(e) =>
                                    form.setData('tax_percent', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Service charge (%)"
                            htmlFor="service_percent"
                            error={form.errors.service_percent}
                        >
                            <Input
                                id="service_percent"
                                inputMode="decimal"
                                required
                                value={form.data.service_percent}
                                onChange={(e) =>
                                    form.setData(
                                        'service_percent',
                                        e.target.value,
                                    )
                                }
                            />
                        </Field>
                    </div>
                    <Field
                        label="Batas diskon tanpa persetujuan owner (%)"
                        htmlFor="discount_limit_percent"
                        hint="Persen dari tagihan sebelum diskon. Di atas batas ini diskon menunggu persetujuan owner."
                        error={form.errors.discount_limit_percent}
                    >
                        <Input
                            id="discount_limit_percent"
                            inputMode="decimal"
                            required
                            value={form.data.discount_limit_percent}
                            onChange={(e) =>
                                form.setData(
                                    'discount_limit_percent',
                                    e.target.value,
                                )
                            }
                        />
                    </Field>
                    <Checkbox
                        id="price_includes_tax"
                        label="Harga kamar sudah termasuk pajak"
                        checked={form.data.price_includes_tax}
                        onChange={(e) =>
                            form.setData('price_includes_tax', e.target.checked)
                        }
                    />
                    <Checkbox
                        id="is_active"
                        label="Properti aktif"
                        hint="Properti nonaktif tidak muncul di pilihan properti."
                        checked={form.data.is_active}
                        onChange={(e) =>
                            form.setData('is_active', e.target.checked)
                        }
                    />
                    <div className="flex gap-2 pt-2">
                        <Button type="submit" disabled={form.processing}>
                            Simpan
                        </Button>
                        <LinkButton variant="secondary" href={cancel}>
                            Batal
                        </LinkButton>
                    </div>
                </form>
            </Card>
        </AppLayout>
    );
}
