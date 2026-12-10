import { Link, router } from '@inertiajs/react';
import { Card, PageHeader, Select } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import audit from '@/routes/audit';
import type { Option } from '@/types';

type Activity = {
    id: number;
    at: string;
    by: string;
    property: string | null;
    subject: string;
    action: string;
    changes: { field: string; old: string | null; new: string | null }[];
};
type Paginator = {
    data: Activity[];
    prev_page_url: string | null;
    next_page_url: string | null;
    current_page: number;
    last_page: number;
};

export default function AuditIndex({
    filters,
    types,
    properties,
    activities,
}: {
    filters: { type: string; property: number | '' };
    types: Option[];
    properties: { id: number; name: string }[];
    activities: Paginator;
}) {
    const apply = (next: { type?: string; property?: string }) => {
        const query = { ...filters, ...next };
        router.get(audit.index.url(), {
            type: query.type || undefined,
            property: query.property || undefined,
        });
    };

    return (
        <AppLayout title="Log audit">
            <PageHeader
                title="Log audit"
                description="Siapa mengubah apa. Hanya bisa dibaca."
            />
            <div className="flex flex-wrap gap-2">
                <Select
                    aria-label="Jenis data"
                    className="w-auto"
                    value={filters.type}
                    onChange={(e) => apply({ type: e.target.value })}
                >
                    <option value="">Semua data</option>
                    {types.map((t) => (
                        <option key={t.value} value={t.value}>
                            {t.label}
                        </option>
                    ))}
                </Select>
                <Select
                    aria-label="Properti"
                    className="w-auto"
                    value={filters.property}
                    onChange={(e) => apply({ property: e.target.value })}
                >
                    <option value="">Semua properti</option>
                    {properties.map((p) => (
                        <option key={p.id} value={p.id}>
                            {p.name}
                        </option>
                    ))}
                </Select>
            </div>

            {activities.data.length === 0 ? (
                <Card>
                    <p className="text-stone-600">Belum ada catatan.</p>
                </Card>
            ) : (
                <ul className="space-y-2">
                    {activities.data.map((a) => (
                        <li key={a.id}>
                            <Card>
                                <p className="font-medium">
                                    {a.subject} {a.action}
                                </p>
                                <p className="text-sm text-stone-600">
                                    {a.at} · {a.by}
                                    {a.property ? ` · ${a.property}` : ''}
                                </p>
                                {a.changes.length > 0 && (
                                    <details className="mt-1 text-sm">
                                        <summary className="cursor-pointer py-2 text-emerald-800">
                                            {a.changes.length} kolom
                                        </summary>
                                        <dl className="space-y-1">
                                            {a.changes.map((c) => (
                                                <div
                                                    key={c.field}
                                                    className="break-words"
                                                >
                                                    <dt className="inline text-stone-500">
                                                        {c.field}:{' '}
                                                    </dt>
                                                    <dd className="inline">
                                                        {c.old !== null && (
                                                            <>
                                                                <span className="text-stone-500 line-through">
                                                                    {c.old}
                                                                </span>{' '}
                                                                →{' '}
                                                            </>
                                                        )}
                                                        {c.new ?? '(kosong)'}
                                                    </dd>
                                                </div>
                                            ))}
                                        </dl>
                                    </details>
                                )}
                            </Card>
                        </li>
                    ))}
                </ul>
            )}

            <nav
                aria-label="Halaman"
                className="flex items-center justify-between text-sm"
            >
                {activities.prev_page_url ? (
                    <Link
                        href={activities.prev_page_url}
                        className="inline-flex min-h-11 items-center underline"
                    >
                        Lebih baru
                    </Link>
                ) : (
                    <span />
                )}
                <span className="text-stone-600">
                    Halaman {activities.current_page} dari{' '}
                    {activities.last_page}
                </span>
                {activities.next_page_url ? (
                    <Link
                        href={activities.next_page_url}
                        className="inline-flex min-h-11 items-center underline"
                    >
                        Lebih lama
                    </Link>
                ) : (
                    <span />
                )}
            </nav>
        </AppLayout>
    );
}
