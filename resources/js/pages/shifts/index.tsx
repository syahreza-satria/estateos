import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { ShiftDetail } from '@/components/shift-detail';
import type { ShiftData } from '@/components/shift-detail';
import { Button, Card, Field, Input, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { digitsOnly, rupiah } from '@/lib/format';
import shifts from '@/routes/shifts';
import type { Option } from '@/types';

type HistoryRow = {
    id: number;
    opened_at: string;
    closed_at: string;
    user: string;
    counted_cash: number;
    difference: number;
};
type Pending = {
    shift_id: number;
    property: string;
    label: string;
    amount: number;
};

export default function ShiftsIndex({
    current,
    suggestedOpening,
    history,
    pending,
    isOwner,
    depositMethods,
}: {
    current: ShiftData | null;
    suggestedOpening: number | null;
    history: HistoryRow[];
    pending: Pending[];
    isOwner: boolean;
    depositMethods: Option[];
}) {
    return (
        <AppLayout title="Kas">
            <PageHeader
                title="Kas"
                description="Shift kasir, pengeluaran, dan setoran properti aktif."
            />

            {pending.length > 0 && (
                <Card className="border-amber-400 bg-amber-50">
                    <h2 className="font-semibold text-amber-950">
                        Perlu tindakan Anda ({pending.length})
                    </h2>
                    <ul className="mt-2 divide-y divide-amber-200 text-sm text-amber-950">
                        {pending.map((p, i) => (
                            <li key={i}>
                                <Link
                                    href={shifts.show(p.shift_id)}
                                    className="flex justify-between gap-3 py-2 hover:underline"
                                >
                                    <span>
                                        {p.property} · {p.label}
                                    </span>
                                    <span className="font-medium whitespace-nowrap">
                                        {rupiah(p.amount)}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </Card>
            )}

            {current ? (
                <ShiftDetail
                    key={current.id}
                    shift={current}
                    isOwner={isOwner}
                    depositMethods={depositMethods}
                />
            ) : (
                <OpenForm suggested={suggestedOpening} />
            )}

            <section className="space-y-2">
                <h2 className="text-lg font-semibold">Riwayat shift</h2>
                <Card>
                    {history.length === 0 ? (
                        <p className="text-sm text-stone-600">
                            Belum ada shift yang ditutup.
                        </p>
                    ) : (
                        <ul className="divide-y divide-stone-200 text-sm">
                            {history.map((h) => (
                                <li key={h.id}>
                                    <Link
                                        href={shifts.show(h.id)}
                                        className="flex justify-between gap-3 py-2 hover:underline"
                                    >
                                        <span>
                                            {h.opened_at} – {h.closed_at}
                                            <br />
                                            <span className="text-stone-600">
                                                {h.user}
                                            </span>
                                        </span>
                                        <span className="text-right whitespace-nowrap">
                                            {rupiah(h.counted_cash)}
                                            <br />
                                            <span
                                                className={
                                                    h.difference === 0
                                                        ? 'text-stone-600'
                                                        : 'font-medium text-red-700'
                                                }
                                            >
                                                Selisih {rupiah(h.difference)}
                                            </span>
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </section>
        </AppLayout>
    );
}

function OpenForm({ suggested }: { suggested: number | null }) {
    const form = useForm({
        opening_cash: suggested === null ? '' : String(suggested),
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(shifts.store.url());
    };

    return (
        <Card className="max-w-lg">
            <form onSubmit={submit} className="space-y-3">
                <h2 className="font-semibold">Buka shift</h2>
                <p className="text-sm text-stone-600">
                    Belum ada shift terbuka. Pembayaran tidak bisa diterima
                    sebelum shift dibuka.
                </p>
                <Field
                    label="Modal awal di laci (Rp)"
                    htmlFor="opening_cash"
                    error={form.errors.opening_cash}
                    hint={
                        suggested === null
                            ? undefined
                            : 'Terisi dari hitungan shift terakhir. Cocokkan dengan uang di laci.'
                    }
                >
                    <Input
                        id="opening_cash"
                        inputMode="numeric"
                        required
                        value={form.data.opening_cash}
                        onChange={(e) =>
                            form.setData(
                                'opening_cash',
                                digitsOnly(e.target.value),
                            )
                        }
                    />
                </Field>
                <Button type="submit" disabled={form.processing}>
                    Buka shift
                </Button>
            </form>
        </Card>
    );
}
