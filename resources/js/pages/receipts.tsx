import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Pagination } from '@/components/pagination';
import type { Paginator } from '@/components/pagination';
import {
    Badge,
    Button,
    Empty,
    Field,
    Input,
    PageHeader,
    textLink,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { receipts as receiptsRoute } from '@/routes';
import payments from '@/routes/payments';
import reservations from '@/routes/reservations';

type Receipt = {
    id: number;
    number: string;
    reservation_id: number;
    guest: string;
    method: string;
    amount: number;
    at: string;
    voided: boolean;
};

export default function Receipts({
    filters,
    receipts,
}: {
    filters: { q: string; from: string; to: string };
    receipts: Paginator<Receipt>;
}) {
    const [values, setValues] = useState(filters);

    const search = (e: FormEvent) => {
        e.preventDefault();
        router.get(receiptsRoute.url(), {
            q: values.q || undefined,
            from: values.from || undefined,
            to: values.to || undefined,
        });
    };

    return (
        <AppLayout title="Kuitansi">
            <PageHeader
                title="Kuitansi"
                description="Cari dan cetak ulang kuitansi properti aktif."
            />
            <form
                onSubmit={search}
                role="search"
                className="flex flex-wrap items-end gap-3"
            >
                <div className="min-w-56 flex-1">
                    <Field label="Nomor kuitansi atau nama tamu" htmlFor="q">
                        <Input
                            id="q"
                            type="search"
                            placeholder="KW-001-000012, 12, atau nama"
                            value={values.q}
                            onChange={(e) =>
                                setValues({ ...values, q: e.target.value })
                            }
                        />
                    </Field>
                </div>
                <Field label="Dari tanggal" htmlFor="from">
                    <Input
                        id="from"
                        type="date"
                        value={values.from}
                        onChange={(e) =>
                            setValues({ ...values, from: e.target.value })
                        }
                    />
                </Field>
                <Field label="Sampai" htmlFor="to">
                    <Input
                        id="to"
                        type="date"
                        value={values.to}
                        onChange={(e) =>
                            setValues({ ...values, to: e.target.value })
                        }
                    />
                </Field>
                <Button type="submit">Cari</Button>
            </form>

            <div className="overflow-hidden rounded-2xl border border-line bg-white">
                {receipts.data.length === 0 ? (
                    <Empty>Tidak ada kuitansi yang cocok.</Empty>
                ) : (
                    <ul className="divide-y divide-line-soft">
                        {receipts.data.map((r) => (
                            <li
                                key={r.id}
                                className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 text-sm sm:px-5"
                            >
                                <span>
                                    <span className="block font-semibold">
                                        {r.number}{' '}
                                        {r.voided && (
                                            <Badge tone="red">Void</Badge>
                                        )}
                                    </span>
                                    <span className="text-ink-faint">
                                        {r.at} · {r.method} ·{' '}
                                        <Link
                                            href={reservations.show(
                                                r.reservation_id,
                                            )}
                                            className="underline"
                                        >
                                            {r.guest}
                                        </Link>
                                    </span>
                                </span>
                                <span className="flex items-center gap-4">
                                    <span
                                        className={cn(
                                            'font-medium whitespace-nowrap',
                                            r.voided &&
                                                'text-ink-faint line-through',
                                        )}
                                    >
                                        {rupiah(r.amount)}
                                    </span>
                                    <a
                                        href={payments.receipt.url(r.id)}
                                        target="_blank"
                                        rel="noreferrer"
                                        className={`inline-flex min-h-9 items-center ${textLink}`}
                                    >
                                        Cetak
                                    </a>
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
            <Pagination page={receipts} />
        </AppLayout>
    );
}
