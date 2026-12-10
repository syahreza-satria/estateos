import { Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Badge, Button, Card, Field, Input, Select } from '@/components/ui';
import { digitsOnly, rupiah } from '@/lib/format';
import folioItems from '@/routes/folio-items';
import payments from '@/routes/payments';
import shifts from '@/routes/shifts';

export type FolioItemRow = {
    id: number;
    type: 'tambahan' | 'diskon';
    description: string;
    amount: number;
    by: string | null;
    pending_approval: boolean;
    voided: boolean;
    void_reason: string | null;
    void_requested: boolean;
};
export type RoomLine = {
    reservation_room_id: number;
    description: string;
    nights: number;
    rate: number;
    amount: number;
};
export type Folio = {
    editable: boolean;
    can_add_charge: boolean;
    room_lines: RoomLine[];
    items: FolioItemRow[];
    room_total: number;
    extra_total: number;
    discount_total: number;
    pending_discount_total: number;
    subtotal: number;
    service: number;
    tax: number;
    tax_included: boolean;
    total: number;
    paid: number;
    balance: number;
    discount_free: number;
};
export type PaymentRow = {
    id: number;
    receipt_number: string;
    method: string;
    bank: string | null;
    amount: number;
    at: string | null;
    by: string | null;
    has_proof: boolean;
    voided: boolean;
    void_reason: string | null;
    void_requested: boolean;
};
export type MethodOption = { value: string; label: string };

function askReason(label: string): string | null {
    const reason = window.prompt(label);

    return reason && reason.trim().length >= 3 ? reason.trim() : null;
}

export function FolioSection({
    reservationId,
    folio,
    payments: paymentRows,
    methods,
    isOwner,
    canPay,
    hasOpenShift,
}: {
    reservationId: number;
    folio: Folio;
    payments: PaymentRow[];
    methods: MethodOption[];
    isOwner: boolean;
    canPay: boolean;
    hasOpenShift: boolean;
}) {
    const voidItem = (item: FolioItemRow) => {
        const reason = askReason(
            isOwner
                ? 'Alasan void (wajib):'
                : 'Alasan pengajuan void (wajib). Owner akan menyetujui:',
        );
        if (reason) {
            router.post(
                folioItems.void.url(item.id),
                { reason },
                { preserveScroll: true },
            );
        }
    };

    return (
        <section aria-labelledby="folio" className="space-y-3">
            <h2 id="folio" className="text-lg font-semibold">
                Folio
            </h2>
            <Card>
                <ul className="divide-y divide-stone-200 text-sm">
                    {folio.room_lines.map((l) => (
                        <li
                            key={l.reservation_room_id}
                            className="flex justify-between gap-3 py-2"
                        >
                            <span>
                                {l.description}{' '}
                                <span className="text-stone-600">
                                    · {l.nights} malam × {rupiah(l.rate)}
                                </span>
                            </span>
                            <span className="font-medium">
                                {rupiah(l.amount)}
                            </span>
                        </li>
                    ))}
                    {folio.items.map((i) => (
                        <ItemRow
                            key={i.id}
                            item={i}
                            isOwner={isOwner}
                            canEdit={folio.editable}
                            onVoid={() => voidItem(i)}
                        />
                    ))}
                    {folio.room_lines.length === 0 &&
                        folio.items.length === 0 && (
                            <li className="py-2 text-stone-600">
                                Belum ada tagihan.
                            </li>
                        )}
                </ul>

                <dl className="mt-3 space-y-1 border-t border-stone-300 pt-3 text-sm">
                    {folio.discount_total > 0 && (
                        <Row
                            label="Diskon"
                            value={`− ${rupiah(folio.discount_total)}`}
                        />
                    )}
                    {folio.service > 0 && (
                        <Row
                            label="Service charge"
                            value={rupiah(folio.service)}
                        />
                    )}
                    {folio.tax > 0 && (
                        <Row
                            label={`Pajak${folio.tax_included ? ' (sudah termasuk harga)' : ''}`}
                            value={rupiah(folio.tax)}
                        />
                    )}
                    <Row
                        label="Total tagihan"
                        value={rupiah(folio.total)}
                        strong
                    />
                    <Row label="Sudah dibayar" value={rupiah(folio.paid)} />
                    <Row
                        label={
                            folio.balance < 0
                                ? 'Kelebihan bayar'
                                : 'Sisa tagihan'
                        }
                        value={rupiah(Math.abs(folio.balance))}
                        strong
                    />
                </dl>
                {folio.pending_discount_total > 0 && (
                    <p className="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-950">
                        Diskon {rupiah(folio.pending_discount_total)} menunggu
                        persetujuan owner dan belum mengurangi tagihan.
                    </p>
                )}
            </Card>

            {folio.editable && (
                <div className="grid gap-3 md:grid-cols-2">
                    {folio.can_add_charge && (
                        <MoneyForm
                            title="Tambah biaya"
                            type="tambahan"
                            reservationId={reservationId}
                            descriptionLabel="Keterangan (mis. laundry)"
                            submitLabel="Catat biaya"
                        />
                    )}
                    <MoneyForm
                        title="Beri diskon"
                        type="diskon"
                        reservationId={reservationId}
                        descriptionLabel="Alasan diskon (wajib)"
                        submitLabel="Catat diskon"
                        hint={
                            isOwner
                                ? 'Sebagai owner, diskon langsung berlaku.'
                                : `Sisa batas tanpa persetujuan owner: ${rupiah(folio.discount_free)}.`
                        }
                    />
                </div>
            )}

            <h2 className="pt-2 text-lg font-semibold">Pembayaran</h2>
            <PaymentList
                rows={paymentRows}
                isOwner={isOwner}
                canEdit={folio.editable}
            />
            {canPay && folio.balance > 0 && !hasOpenShift && (
                <Card className="border-amber-400 bg-amber-50">
                    <p className="text-sm text-amber-950">
                        Pembayaran tidak bisa diterima tanpa shift kasir yang
                        terbuka.{' '}
                        <Link
                            href={shifts.index()}
                            className="font-medium underline"
                        >
                            Buka shift di menu Kas
                        </Link>
                    </p>
                </Card>
            )}
            {canPay && folio.balance > 0 && hasOpenShift && (
                <PaymentForm
                    reservationId={reservationId}
                    balance={folio.balance}
                    methods={methods}
                />
            )}
        </section>
    );
}

function Row({
    label,
    value,
    strong,
}: {
    label: string;
    value: string;
    strong?: boolean;
}) {
    return (
        <div
            className={`flex justify-between gap-3 ${strong ? 'font-semibold' : ''}`}
        >
            <dt>{label}</dt>
            <dd>{value}</dd>
        </div>
    );
}

function ItemRow({
    item,
    isOwner,
    canEdit,
    onVoid,
}: {
    item: FolioItemRow;
    isOwner: boolean;
    canEdit: boolean;
    onVoid: () => void;
}) {
    const sign = item.type === 'diskon' ? '− ' : '';

    return (
        <li className="py-2">
            <div className="flex justify-between gap-3">
                <span
                    className={item.voided ? 'text-stone-500 line-through' : ''}
                >
                    {item.type === 'diskon' ? 'Diskon: ' : ''}
                    {item.description}
                    {item.by && (
                        <span className="text-stone-500"> · {item.by}</span>
                    )}
                </span>
                <span
                    className={`font-medium whitespace-nowrap ${item.voided ? 'text-stone-500 line-through' : ''}`}
                >
                    {sign}
                    {rupiah(item.amount)}
                </span>
            </div>
            <div className="mt-1 flex flex-wrap items-center gap-2">
                {item.voided && (
                    <Badge tone="red">Void: {item.void_reason}</Badge>
                )}
                {item.pending_approval && (
                    <Badge tone="amber">Menunggu persetujuan owner</Badge>
                )}
                {item.void_requested && (
                    <Badge tone="amber">
                        Pengajuan void: {item.void_reason}
                    </Badge>
                )}
                {isOwner && item.pending_approval && (
                    <Button
                        className="min-h-9 px-3"
                        onClick={() =>
                            router.post(
                                folioItems.approve.url(item.id),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        Setujui diskon
                    </Button>
                )}
                {isOwner && item.void_requested && (
                    <>
                        <Button
                            className="min-h-9 px-3"
                            onClick={() =>
                                router.post(
                                    folioItems.voidApprove.url(item.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Setujui void
                        </Button>
                        <Button
                            variant="secondary"
                            className="min-h-9 px-3"
                            onClick={() =>
                                router.post(
                                    folioItems.voidReject.url(item.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Tolak
                        </Button>
                    </>
                )}
                {canEdit && !item.voided && !item.void_requested && (
                    <Button
                        variant="ghost"
                        className="min-h-9 px-3 text-red-700"
                        onClick={onVoid}
                    >
                        {item.pending_approval ? 'Batalkan' : 'Void'}
                    </Button>
                )}
            </div>
        </li>
    );
}

function MoneyForm({
    title,
    type,
    reservationId,
    descriptionLabel,
    submitLabel,
    hint,
}: {
    title: string;
    type: 'tambahan' | 'diskon';
    reservationId: number;
    descriptionLabel: string;
    submitLabel: string;
    hint?: string;
}) {
    const form = useForm({ type, description: '', amount: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(folioItems.store.url(reservationId), {
            preserveScroll: true,
            onSuccess: () => form.reset('description', 'amount'),
        });
    };

    return (
        <Card>
            <form onSubmit={submit} className="space-y-3">
                <h3 className="font-medium">{title}</h3>
                <Field
                    label={descriptionLabel}
                    htmlFor={`desc-${type}`}
                    error={form.errors.description}
                >
                    <Input
                        id={`desc-${type}`}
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
                    htmlFor={`amount-${type}`}
                    error={form.errors.amount}
                    hint={hint}
                >
                    <Input
                        id={`amount-${type}`}
                        inputMode="numeric"
                        required
                        value={form.data.amount}
                        onChange={(e) =>
                            form.setData('amount', digitsOnly(e.target.value))
                        }
                    />
                </Field>
                <Button type="submit" disabled={form.processing}>
                    {submitLabel}
                </Button>
            </form>
        </Card>
    );
}

function PaymentList({
    rows,
    isOwner,
    canEdit,
}: {
    rows: PaymentRow[];
    isOwner: boolean;
    canEdit: boolean;
}) {
    if (rows.length === 0) {
        return (
            <Card>
                <p className="text-sm text-stone-600">Belum ada pembayaran.</p>
            </Card>
        );
    }

    const voidPayment = (p: PaymentRow) => {
        const reason = askReason(
            isOwner
                ? 'Alasan void pembayaran (wajib):'
                : 'Alasan pengajuan void (wajib). Owner akan menyetujui:',
        );
        if (reason) {
            router.post(
                payments.void.url(p.id),
                { reason },
                { preserveScroll: true },
            );
        }
    };

    return (
        <Card>
            <ul className="divide-y divide-stone-200 text-sm">
                {rows.map((p) => (
                    <li key={p.id} className="py-2">
                        <div className="flex justify-between gap-3">
                            <span
                                className={
                                    p.voided
                                        ? 'text-stone-500 line-through'
                                        : ''
                                }
                            >
                                {p.receipt_number} · {p.method}
                                {p.bank ? ` (${p.bank})` : ''}
                                <span className="text-stone-500">
                                    {' '}
                                    · {p.at}
                                    {p.by ? ` · ${p.by}` : ''}
                                </span>
                            </span>
                            <span
                                className={`font-medium whitespace-nowrap ${p.voided ? 'text-stone-500 line-through' : ''}`}
                            >
                                {rupiah(p.amount)}
                            </span>
                        </div>
                        <div className="mt-1 flex flex-wrap items-center gap-2">
                            {p.voided && (
                                <Badge tone="red">Void: {p.void_reason}</Badge>
                            )}
                            {p.void_requested && (
                                <Badge tone="amber">
                                    Pengajuan void: {p.void_reason}
                                </Badge>
                            )}
                            <a
                                href={payments.receipt.url(p.id)}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex min-h-9 items-center text-emerald-800 underline"
                            >
                                Kuitansi
                            </a>
                            <a
                                href={payments.receipt.url(p.id, {
                                    query: { download: 1 },
                                })}
                                className="inline-flex min-h-9 items-center text-emerald-800 underline"
                            >
                                Unduh PDF
                            </a>
                            {p.has_proof && (
                                <a
                                    href={payments.proof.url(p.id)}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex min-h-9 items-center text-emerald-800 underline"
                                >
                                    Bukti
                                </a>
                            )}
                            {isOwner && p.void_requested && (
                                <>
                                    <Button
                                        className="min-h-9 px-3"
                                        onClick={() =>
                                            router.post(
                                                payments.voidApprove.url(p.id),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Setujui void
                                    </Button>
                                    <Button
                                        variant="secondary"
                                        className="min-h-9 px-3"
                                        onClick={() =>
                                            router.post(
                                                payments.voidReject.url(p.id),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Tolak
                                    </Button>
                                </>
                            )}
                            {canEdit && !p.voided && !p.void_requested && (
                                <Button
                                    variant="ghost"
                                    className="min-h-9 px-3 text-red-700"
                                    onClick={() => voidPayment(p)}
                                >
                                    Void
                                </Button>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
        </Card>
    );
}

function PaymentForm({
    reservationId,
    balance,
    methods,
}: {
    reservationId: number;
    balance: number;
    methods: MethodOption[];
}) {
    const form = useForm<{
        method: string;
        amount: string;
        bank: string;
        proof: File | null;
    }>({
        method: 'tunai',
        amount: '',
        bank: '',
        proof: null,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(payments.store.url(reservationId), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => form.reset('amount', 'bank', 'proof'),
        });
    };

    return (
        <Card>
            <form onSubmit={submit} className="space-y-3">
                <h3 className="font-medium">Terima pembayaran</h3>
                <Field
                    label="Metode"
                    htmlFor="pay-method"
                    error={form.errors.method}
                >
                    <Select
                        id="pay-method"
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
                    label="Nominal (Rp)"
                    htmlFor="pay-amount"
                    error={form.errors.amount}
                >
                    <div className="flex gap-2">
                        <Input
                            id="pay-amount"
                            inputMode="numeric"
                            required
                            value={form.data.amount}
                            onChange={(e) =>
                                form.setData(
                                    'amount',
                                    digitsOnly(e.target.value),
                                )
                            }
                        />
                        <Button
                            variant="secondary"
                            onClick={() =>
                                form.setData('amount', String(balance))
                            }
                        >
                            Lunasi
                        </Button>
                    </div>
                </Field>
                {form.data.method === 'transfer' && (
                    <Field
                        label="Bank"
                        htmlFor="pay-bank"
                        error={form.errors.bank}
                    >
                        <Input
                            id="pay-bank"
                            required
                            maxLength={60}
                            value={form.data.bank}
                            onChange={(e) =>
                                form.setData('bank', e.target.value)
                            }
                        />
                    </Field>
                )}
                {(form.data.method === 'transfer' ||
                    form.data.method === 'qris') && (
                    <Field
                        label="Bukti (opsional, JPG/PNG/PDF maks. 4 MB)"
                        htmlFor="pay-proof"
                        error={form.errors.proof}
                    >
                        <Input
                            id="pay-proof"
                            type="file"
                            accept="image/jpeg,image/png,application/pdf"
                            onChange={(e) =>
                                form.setData(
                                    'proof',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                    </Field>
                )}
                <Button type="submit" disabled={form.processing}>
                    Terima pembayaran
                </Button>
            </form>
        </Card>
    );
}
