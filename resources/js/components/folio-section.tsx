import { Link, router, useForm } from '@inertiajs/react';
import { celebrate } from '@/lib/motion';
import { CountUp } from '@/components/motion';
import { unlessRejected } from '@/lib/forms';
import { askVoidReason } from '@/lib/dialog';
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
    textLink,
} from '@/components/ui';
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

/** Rincian tagihan dan form biaya/diskon. */
export function FolioLedger({
    reservationId,
    folio,
    isOwner,
}: {
    reservationId: number;
    folio: Folio;
    isOwner: boolean;
}) {
    const voidItem = async (item: FolioItemRow) => {
        const reason = await askVoidReason(isOwner);
        if (reason) {
            router.post(
                folioItems.void.url(item.id),
                { reason },
                { preserveScroll: true },
            );
        }
    };

    return (
        <>
            <Panel id="folio" title="Folio">
                {folio.room_lines.length === 0 && folio.items.length === 0 ? (
                    <Empty>Belum ada tagihan.</Empty>
                ) : (
                    <ul className="divide-y divide-line-soft px-4 text-sm sm:px-5">
                        {folio.room_lines.map((l) => (
                            <li
                                key={l.reservation_room_id}
                                className="flex justify-between gap-3 py-3"
                            >
                                <span>
                                    {l.description}{' '}
                                    <span className="text-ink-faint">
                                        · {l.nights} malam × {rupiah(l.rate)}
                                    </span>
                                </span>
                                <span className="font-medium whitespace-nowrap">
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
                    </ul>
                )}
                {folio.pending_discount_total > 0 && (
                    <Notice className="m-4 mt-0 sm:m-5 sm:mt-0">
                        Diskon {rupiah(folio.pending_discount_total)} menunggu
                        persetujuan owner dan belum mengurangi tagihan.
                    </Notice>
                )}
            </Panel>

            {folio.editable && (
                <div className="grid gap-4 md:grid-cols-2">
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
        </>
    );
}

/** Ringkasan tagihan dan penerimaan pembayaran. */
export function BillSummary({
    reservationId,
    folio,
    methods,
    canPay,
    hasOpenShift,
}: {
    reservationId: number;
    folio: Folio;
    methods: MethodOption[];
    canPay: boolean;
    hasOpenShift: boolean;
}) {
    return (
        <Card className="space-y-4">
            <dl className="space-y-1.5 text-sm">
                {folio.discount_total > 0 && (
                    <Row
                        label="Diskon"
                        value={`− ${rupiah(folio.discount_total)}`}
                    />
                )}
                {folio.service > 0 && (
                    <Row label="Service charge" value={rupiah(folio.service)} />
                )}
                {folio.tax > 0 && (
                    <Row
                        label={`Pajak${folio.tax_included ? ' (sudah termasuk harga)' : ''}`}
                        value={rupiah(folio.tax)}
                    />
                )}
                <Row
                    label="Total tagihan"
                    value={<CountUp value={folio.total} format={rupiah} />}
                    strong
                />
                <Row
                    label="Sudah dibayar"
                    value={<CountUp value={folio.paid} format={rupiah} />}
                />
                <div className="flex items-baseline justify-between gap-3 border-t border-line pt-3">
                    <dt className="font-semibold">
                        {folio.balance < 0 ? 'Kelebihan bayar' : 'Sisa tagihan'}
                    </dt>
                    <dd className="text-2xl font-medium tracking-[-0.02em] whitespace-nowrap">
                        <CountUp
                            value={Math.abs(folio.balance)}
                            format={rupiah}
                        />
                    </dd>
                </div>
            </dl>
            {canPay && folio.balance > 0 && !hasOpenShift && (
                <Notice>
                    Pembayaran tidak bisa diterima tanpa shift kasir yang
                    terbuka.{' '}
                    <Link
                        href={shifts.index()}
                        className="font-semibold underline"
                    >
                        Buka shift di menu Kas
                    </Link>
                </Notice>
            )}
            {canPay && folio.balance > 0 && hasOpenShift && (
                <PaymentForm
                    reservationId={reservationId}
                    balance={folio.balance}
                    methods={methods}
                />
            )}
        </Card>
    );
}

function Row({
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
            className={`flex justify-between gap-3 ${strong ? 'font-semibold' : 'text-ink-soft'}`}
        >
            <dt>{label}</dt>
            <dd className="whitespace-nowrap">{value}</dd>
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
        <li className="py-3">
            <div className="flex justify-between gap-3">
                <span
                    className={item.voided ? 'text-ink-faint line-through' : ''}
                >
                    {item.type === 'diskon' ? 'Diskon: ' : ''}
                    {item.description}
                    {item.by && (
                        <span className="text-ink-faint"> · {item.by}</span>
                    )}
                </span>
                <span
                    className={`font-medium whitespace-nowrap ${item.voided ? 'text-ink-faint line-through' : ''}`}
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
                        size="sm"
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
                            size="sm"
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
                            size="sm"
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
                    <Button variant="danger" size="sm" onClick={onVoid}>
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
                <h3 className="font-semibold">{title}</h3>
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
                <Button
                    type="submit"
                    variant="secondary"
                    disabled={form.processing}
                >
                    {submitLabel}
                </Button>
            </form>
        </Card>
    );
}

export function PaymentList({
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
            <Panel title="Pembayaran">
                <Empty>Belum ada pembayaran.</Empty>
            </Panel>
        );
    }

    const voidPayment = async (p: PaymentRow) => {
        const reason = await askVoidReason(isOwner);
        if (reason) {
            router.post(
                payments.void.url(p.id),
                { reason },
                { preserveScroll: true },
            );
        }
    };

    return (
        <Panel title="Pembayaran">
            <ul className="divide-y divide-line-soft px-4 text-sm sm:px-5">
                {rows.map((p) => (
                    <li key={p.id} className="py-3">
                        <div className="flex justify-between gap-3">
                            <span
                                className={
                                    p.voided
                                        ? 'text-ink-faint line-through'
                                        : ''
                                }
                            >
                                {p.receipt_number} · {p.method}
                                {p.bank ? ` (${p.bank})` : ''}
                                <span className="text-ink-faint">
                                    {' '}
                                    · {p.at}
                                    {p.by ? ` · ${p.by}` : ''}
                                </span>
                            </span>
                            <span
                                className={`font-medium whitespace-nowrap ${p.voided ? 'text-ink-faint line-through' : ''}`}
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
                                className={`inline-flex min-h-9 items-center ${textLink}`}
                            >
                                Kuitansi
                            </a>
                            <a
                                href={payments.receipt.url(p.id, {
                                    query: { download: 1 },
                                })}
                                className={`inline-flex min-h-9 items-center ${textLink}`}
                            >
                                Unduh PDF
                            </a>
                            {p.has_proof && (
                                <a
                                    href={payments.proof.url(p.id)}
                                    target="_blank"
                                    rel="noreferrer"
                                    className={`inline-flex min-h-9 items-center ${textLink}`}
                                >
                                    Bukti
                                </a>
                            )}
                            {isOwner && p.void_requested && (
                                <>
                                    <Button
                                        size="sm"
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
                                        size="sm"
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
                                    variant="danger"
                                    size="sm"
                                    onClick={() => voidPayment(p)}
                                >
                                    Void
                                </Button>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
        </Panel>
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
            onSuccess: (page) =>
                unlessRejected(() => {
                    form.setData((data) => ({
                        ...data,
                        amount: '',
                        bank: '',
                        proof: null,
                    }));
                    // Tagihan lunas.
                    if ((page.props.folio as Folio).balance <= 0) {
                        celebrate();
                    }
                })(page),
        });
    };

    return (
        <form onSubmit={submit} className="space-y-3 border-t border-line pt-4">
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
                            form.setData('amount', digitsOnly(e.target.value))
                        }
                    />
                    <Button
                        variant="secondary"
                        onClick={() => form.setData('amount', String(balance))}
                    >
                        Lunasi
                    </Button>
                </div>
            </Field>
            {form.data.method === 'transfer' && (
                <Field label="Bank" htmlFor="pay-bank" error={form.errors.bank}>
                    <Input
                        id="pay-bank"
                        required
                        maxLength={60}
                        value={form.data.bank}
                        onChange={(e) => form.setData('bank', e.target.value)}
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
                            form.setData('proof', e.target.files?.[0] ?? null)
                        }
                    />
                </Field>
            )}
            <Button type="submit" className="w-full" disabled={form.processing}>
                Terima pembayaran
            </Button>
        </form>
    );
}
