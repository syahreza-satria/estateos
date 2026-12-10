import { Link, usePage } from '@inertiajs/react';
import { Badge, Card, LinkButton, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import properties from '@/routes/properties';

type Row = {
    id: number;
    name: string;
    type: string;
    address: string | null;
    is_active: boolean;
    rooms_count: number;
    room_types_count: number;
};

export default function PropertiesIndex({
    properties: rows,
}: {
    properties: Row[];
}) {
    const isOwner = usePage().props.auth.user?.is_owner;

    return (
        <AppLayout title="Properti">
            <PageHeader
                title="Properti"
                actions={
                    isOwner && (
                        <LinkButton href={properties.create()}>
                            Tambah properti
                        </LinkButton>
                    )
                }
            />
            {rows.length === 0 ? (
                <Card>
                    <p className="text-stone-600">Belum ada properti.</p>
                </Card>
            ) : (
                <ul className="grid gap-3 md:grid-cols-2">
                    {rows.map((p) => (
                        <li key={p.id}>
                            <Link
                                href={properties.show(p.id)}
                                className="block rounded-xl border border-stone-200 bg-white p-4 shadow-xs hover:border-emerald-700 sm:p-5"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <h2 className="text-lg font-semibold text-stone-900">
                                        {p.name}
                                    </h2>
                                    <Badge
                                        tone={p.is_active ? 'green' : 'stone'}
                                    >
                                        {p.is_active ? 'Aktif' : 'Nonaktif'}
                                    </Badge>
                                </div>
                                <p className="mt-1 text-sm text-stone-600">
                                    {p.type === 'hotel'
                                        ? 'Hotel'
                                        : 'Guesthouse'}
                                    {p.address ? ` · ${p.address}` : ''}
                                </p>
                                <p className="mt-3 text-sm text-stone-700">
                                    {p.rooms_count} kamar · {p.room_types_count}{' '}
                                    tipe kamar
                                </p>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </AppLayout>
    );
}
