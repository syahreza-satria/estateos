import { Link, router, useForm } from '@inertiajs/react';
import { celebrate } from '@/lib/motion';
import { CountUp } from '@/components/motion';
import { unlessRejected } from '@/lib/forms';
import { askVoidReason, confirmAction } from '@/lib/dialog';
import type { FormEvent, ReactNode } from 'react';
import {
    Badge,
    Button,
    Card,
    Empty,
    Field,
    Input,
    Notice,
    Panel,
    Select,
    Textarea,
} from '@/components/ui';
import { digitsOnly, rupiah } from '@/lib/format';
import cashDeposits from '@/routes/cash-deposits';
import cashExpenses from '@/routes/cash-expenses';
import reservations from '@/routes/reservations';
import shifts from '@/routes/shifts';
import type { Option } from '@/types';

export type CashEntry = {
    id: number;
    amount: number;
    description: string;
    by: string | null;
    received_here: boolean;
    returned_here: boolean;
    voided: boolean;
    void_reason: string | null;
    void_requested: boolean;
    received_by?: string | null;
};
export type ShiftPayment = {
    id: number;
    reservation_id: number;
    receipt_number: string;
    guest: string;
    method: string;
    amount: number;
    received_here: boolean;
    returned_here: boolean;
    voided: boolean;
    void_reason: string | null;
};
export type ShiftData = {
    id: number;
    property: string;
    is_open: boolean;
    opened_at: string;
    opened_by: string;
    closed_at: string | null;
    closed_by: string | null;
    counted_cash: number | null;
    difference: number | null;
    note: string | null;
    summary: {
        opening: number;
        cash_payments: number;
        returned: number;
        expenses: number;
        deposits: number;
        refunds: number;
        expected: number;
        noncash: Record<string, number>;
    };
    payments: ShiftPayment[];
    expenses: CashEntry[];
    deposits: CashEntry[];
};

const noncashLabel: Record<string, string> = {
    transfer: 'Transfer',
    qris: 'QRIS',
    kartu: 'Kartu',
    ota_prepaid: 'Prabayar OTA',
};

const post = (url: string, data: Record<string, string> = {}) =>
    router.post(url, data, { preserveScroll: true });

export function ShiftDetail({
    shift,
    isOwner,
    depositMethods,
}: {
    shift: ShiftData;
    isOwner: boolean;
    depositMethods: Option[];
}) {
    const s = shift.summary;

    return (
        <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div className="min-w-0 space-y-5 xl:col-start-2 xl:row-start-1">
                <Card>
                    <div className="flex flex-wrap items-center gap-2 text-sm text-ink-soft">
                        <Badge tone={shift.is_open ? 'green' : 'stone'}>
                            {shift.is_open ? 'Terbuka' : 'Ditutup'}
                        </Badge>
                        <span>
                            Dibuka {shift.opened_at} oleh {shift.opened_by}
                            {shift.closed_at &&
                                ` · ditutup ${shift.closed_at} oleh ${shift.closed_by}`}
                        </span>
                    </div>
                    <dl className="mt-4 space-y-1.5 text-sm">
                        <Line label="Modal awal" value={rupiah(s.opening)} />
                        <Line
                            label="Pembayaran tunai"
                            value={`+ ${rupiah(s.cash_payments)}`}
                        />
                        {s.returned > 0 && (
                            <Line
                                label="Kas kembali (void)"
                                value={`+ ${rupiah(s.returned)}`}
                            />
                        )}
                        <Line
                            label="Pengeluaran"
                            value={`− ${rupiah(s.expenses)}`}
                        />
                        <Line
                            label="Setoran"
                            value={`− ${rupiah(s.deposits)}`}
                        />
                        {s.refunds > 0 && (
                            <Line
                                label="Pengembalian void pembayaran"
                                value={`− ${rupiah(s.refunds)}`}
                            />
                        )}
                        <Line
                            label="Kas seharusnya di laci"
                            value={
                                <CountUp value={s.expected} format={rupiah} />
                            }
                            strong
                        />
                        {shift.counted_cash !== null && (
                            <>
                                <Line
                                    label="Kas dihitung"
                                    value={rupiah(shift.counted_cash)}
                                />
                                <Line
                                    label="Selisih"
                                    value={rupiah(shift.difference)}
                                    strong
                                />
                            </>
                        )}
                    </dl>
                    {shift.note && (
                        <Notice className="mt-3">Catatan: {shift.note}</Notice>
                    )}
                    {Object.keys(s.noncash).length > 0 && (
                        <p className="mt-3 text-sm text-ink-faint">
                            Non-tunai (tidak masuk laci):{' '}
                            {Object.entries(s.noncash)
                                .map(
                                    ([m, v]) =>
                                        `${noncashLabel[m] ?? m} ${rupiah(v)}`,
                                )
                                .join(' · ')}
                        </p>
                    )}
                </Card>

                {shift.is_open && (
                    <CloseForm shiftId={shift.id} expected={s.expected} />
                )}
            </div>

            <div className="min-w-0 space-y-5 xl:col-start-1 xl:row-start-1">
                {shift.is_open && (
                    <div className="grid items-start gap-4 md:grid-cols-2">
                        <ExpenseForm shiftId={shift.id} />
                        <DepositForm
                            shiftId={shift.id}
                            methods={depositMethods}
                        />
                    </div>
                )}

                <Entries
                    title="Pengeluaran"
                    rows={shift.expenses}
                    isOwner={isOwner}
                    routes={cashExpenses}
                />
                <Entries
                    title="Setoran kas"
                    rows={shift.deposits}
                    isOwner={isOwner}
                    routes={cashDeposits}
                    confirmUrl={(id) => cashDeposits.confirm.url(id)}
                />

                <Panel title="Pembayaran">
                    {shift.payments.length === 0 ? (
                        <Empty>Belum ada pembayaran.</Empty>
                    ) : (
                        <ul className="divide-y divide-line-soft px-4 text-sm sm:px-5">
                            {shift.payments.map((p) => (
                                <li key={p.id} className="py-3">
                                    <Link
                                        href={reservations.show(
                                            p.reservation_id,
                                        )}
                                        className="flex justify-between gap-3 hover:underline"
                                    >
                                        <span>
                                            {p.receipt_number} · {p.guest} ·{' '}
                                            {p.method}
                                        </span>
                                        <span className="font-medium whitespace-nowrap">
                                            {rupiah(p.amount)}
                                        </span>
                                    </Link>
                                    {p.voided && (
                                        <Badge tone="red">
                                            {p.returned_here && !p.received_here
                                                ? 'Dikembalikan di shift ini'
                                                : 'Void'}
                                            : {p.void_reason}
                                        </Badge>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </div>
    );
}

function Line({
    label,
    value,
    strong,
}: {
    label: string;
    value: ReactNode;
    strong?: boolean;
}) {
    return (
        <div
            className={`flex justify-between gap-3 ${strong ? 'border-t border-line pt-2 font-semibold' : 'text-ink-soft'}`}
        >
            <dt>{label}</dt>
            <dd className="whitespace-nowrap">{value}</dd>
        </div>
    );
}

function Entries({
    title,
    rows,
    isOwner,
    routes,
    confirmUrl,
}: {
    title: string;
    rows: CashEntry[];
    isOwner: boolean;
    routes: typeof cashExpenses | typeof cashDeposits;
    confirmUrl?: (id: number) => string;
}) {
    const voidEntry = async (row: CashEntry) => {
        const reason = await askVoidReason(isOwner);
        if (reason) {
            post(routes.void.url(row.id), { reason });
        }
    };

    return (
        <Panel title={title}>
            {rows.length === 0 ? (
                <Empty>Belum ada.</Empty>
            ) : (
                <ul className="divide-y divide-line-soft px-4 text-sm sm:px-5">
                    {rows.map((r) => (
                        <li key={r.id} className="py-3">
                            <div className="flex justify-between gap-3">
                                <span
                                    className={
                                        r.voided
                                            ? 'text-ink-faint line-through'
                                            : ''
                                    }
                                >
                                    {r.description}
                                    {r.by && (
                                        <span className="text-ink-faint">
                                            {' '}
                                            · {r.by}
                                        </span>
                                    )}
                                </span>
                                <span
                                    className={`font-medium whitespace-nowrap ${r.voided ? 'text-ink-faint line-through' : ''}`}
                                >
                                    {rupiah(r.amount)}
                                </span>
                            </div>
                            <div className="mt-1 flex flex-wrap items-center gap-2">
                                {r.voided && (
                                    <Badge tone="red">
                                        {r.returned_here && !r.received_here
                                            ? 'Kembali ke laci di shift ini'
                                            : 'Void'}
                                        : {r.void_reason}
                                    </Badge>
                                )}
                                {r.void_requested && (
                                    <Badge tone="amber">
                                        Pengajuan void: {r.void_reason}
                                    </Badge>
                                )}
                                {confirmUrl &&
                                    !r.voided &&
                                    (r.received_by ? (
                                        <Badge tone="green">
                                            Diterima {r.received_by}
                                        </Badge>
                                    ) : (
                                        <Badge tone="amber">
                                            Belum diterima owner
                                        </Badge>
                                    ))}
                                {confirmUrl &&
                                    isOwner &&
                                    !r.voided &&
                                    !r.received_by &&
                                    !r.void_requested && (
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                post(confirmUrl(r.id))
                                            }
                                        >
                                            Terima
                                        </Button>
                                    )}
                                {isOwner && r.void_requested && (
                                    <>
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                post(
                                                    routes.voidApprove.url(
                                                        r.id,
                                                    ),
                                                )
                                            }
                                        >
                                            Setujui void
                                        </Button>
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            onClick={() =>
                                                post(
                                                    routes.voidReject.url(r.id),
                                                )
                                            }
                                        >
                                            Tolak
                                        </Button>
                                    </>
                                )}
                                {!r.voided &&
                                    !r.void_requested &&
                                    !r.received_by && (
                                        <Button
                                            variant="danger"
                                            size="sm"
                                            onClick={() => voidEntry(r)}
                                        >
                                            Void
                                        </Button>
                                    )}
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}

function ExpenseForm({ shiftId }: { shiftId: number }) {
    const form = useForm({ description: '', amount: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(cashExpenses.store.url(shiftId), {
            preserveScroll: true,
            onSuccess: unlessRejected(() =>
                form.setData((data) => ({
                    ...data,
                    description: '',
                    amount: '',
                })),
            ),
        });
    };

    return (
        <Card>
            <form onSubmit={submit} className="space-y-3">
                <h3 className="font-semibold">Catat pengeluaran</h3>
                <Field
                    label="Keterangan (mis. beli galon)"
                    htmlFor="expense-desc"
                    error={form.errors.description}
                >
                    <Input
                        id="expense-desc"
                        required
                        maxLength={255}
                        value={form.data.description}
                        onChange={(e) =>
                            form.setData('description', e.target.value)
                        }
                    />
                </Field>
                <Field
                    label="Nominal (Rp)"
                    htmlFor="expense-amount"
                    error={form.errors.amount}
                >
                    <Input
                        id="expense-amount"
                        inputMode="numeric"
                        required
                        value={form.data.amount}
                        onChange={(e) =>
                            form.setData('amount', digitsOnly(e.target.value))
                        }
                    />
                </Field>
                <Button
                    type="submit"
                    variant="secondary"
                    disabled={form.processing}
                >
                    Catat pengeluaran
                </Button>
            </form>
        </Card>
    );
}

function DepositForm({
    shiftId,
    methods,
}: {
    shiftId: number;
    methods: Option[];
}) {
    const form = useForm({ method: 'tunai', recipient: '', amount: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(cashDeposits.store.url(shiftId), {
            preserveScroll: true,
            onSuccess: unlessRejected(() =>
                form.setData((data) => ({
                    ...data,
                    recipient: '',
                    amount: '',
                })),
            ),
        });
    };

    return (
        <Card>
            <form onSubmit={submit} className="space-y-3">
                <h3 className="font-semibold">Setor kas</h3>
                <Field
                    label="Cara setor"
                    htmlFor="deposit-method"
                    error={form.errors.method}
                >
                    <Select
                        id="deposit-method"
                        value={form.data.method}
                        onChange={(e) => form.setData('method', e.target.value)}
                    >
                        {methods.map((m) => (
                            <option key={m.value} value={m.value}>
                                {m.label}
                            </option>
                        ))}
                    </Select>
                </Field>
                <Field
                    label="Penerima"
                    htmlFor="deposit-recipient"
                    error={form.errors.recipient}
                >
                    <Input
                        id="deposit-recipient"
                        required
                        maxLength={100}
                        value={form.data.recipient}
                        onChange={(e) =>
                            form.setData('recipient', e.target.value)
                        }
                    />
                </Field>
                <Field
                    label="Nominal (Rp)"
                    htmlFor="deposit-amount"
                    error={form.errors.amount}
                >
                    <Input
                        id="deposit-amount"
                        inputMode="numeric"
                        required
                        value={form.data.amount}
                        onChange={(e) =>
                            form.setData('amount', digitsOnly(e.target.value))
                        }
                    />
                </Field>
                <Button
                    type="submit"
                    variant="secondary"
                    disabled={form.processing}
                >
                    Catat setoran
                </Button>
            </form>
        </Card>
    );
}

function CloseForm({
    shiftId,
    expected,
}: {
    shiftId: number;
    expected: number;
}) {
    const form = useForm({ counted_cash: '', note: '' });
    const difference =
        form.data.counted_cash === ''
            ? null
            : Number(form.data.counted_cash) - expected;

    const submit = async (e: FormEvent) => {
        e.preventDefault();
        const confirmed = await confirmAction({
            title: 'Tutup shift ini?',
            text: 'Setelah ditutup tidak bisa diubah.',
            confirmText: 'Tutup shift',
        });
        if (confirmed) {
            form.post(shifts.close.url(shiftId), {
                // Ditutup tanpa selisih.
                onSuccess: (page) => {
                    const closed = page.props.shift as
                        | { difference: number | null }
                        | undefined;
                    if (closed?.difference === 0) {
                        celebrate();
                    }
                },
            });
        }
    };

    return (
        <Panel title="Tutup shift">
            <form onSubmit={submit} className="space-y-3 p-4 sm:p-5">
                <Field
                    label="Uang tunai di laci (hitung fisik)"
                    htmlFor="counted"
                    error={form.errors.counted_cash}
                >
                    <Input
                        id="counted"
                        inputMode="numeric"
                        required
                        value={form.data.counted_cash}
                        onChange={(e) =>
                            form.setData(
                                'counted_cash',
                                digitsOnly(e.target.value),
                            )
                        }
                    />
                </Field>
                {difference !== null && (
                    <p
                        role="status"
                        className={`text-sm font-medium ${difference === 0 ? 'text-mint-ink' : 'text-danger'}`}
                    >
                        {difference === 0
                            ? 'Cocok, tidak ada selisih.'
                            : `Selisih ${rupiah(difference)} (${difference > 0 ? 'lebih' : 'kurang'}). Catatan wajib diisi.`}
                    </p>
                )}
                <Field
                    label="Catatan"
                    htmlFor="close-note"
                    error={form.errors.note}
                >
                    <Textarea
                        id="close-note"
                        required={difference !== null && difference !== 0}
                        value={form.data.note}
                        onChange={(e) => form.setData('note', e.target.value)}
                    />
                </Field>
                <Button type="submit" disabled={form.processing}>
                    Tutup shift
                </Button>
            </form>
        </Panel>
    );
}
