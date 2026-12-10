import { Link } from '@inertiajs/react';
import { Empty, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/dates';
import { rupiah } from '@/lib/format';
import reservations from '@/routes/reservations';

type Receivable = {
    reservation_id: number;
    guest: string;
    phone: string | null;
    checked_out: string | null;
    initial: number;
    balance: number;
};

export default function Receivables({
    receivables,
    total,
}: {
    receivables: Receivable[];
    total: number;
}) {
    return (
        <AppLayout title="Piutang">
            <PageHeader
                title="Piutang"
                description={
                    receivables.length > 0
                        ? `${receivables.length} tamu · total ${rupiah(total)}`
                        : 'Tamu yang sudah check-out tapi belum lunas.'
                }
            />
            <div className="overflow-hidden rounded-2xl border border-line bg-white">
                {receivables.length === 0 ? (
                    <Empty>Tidak ada piutang di properti ini.</Empty>
                ) : (
                    <ul className="divide-y divide-line-soft">
                        {receivables.map((r) => (
                            <li key={r.reservation_id}>
                                <Link
                                    href={reservations.show(r.reservation_id)}
                                    className="flex flex-wrap items-center justify-between gap-x-4 px-4 py-3 text-sm hover:bg-surface sm:px-5"
                                >
                                    <span>
                                        <span className="block font-semibold">
                                            {r.guest}
                                        </span>
                                        <span className="text-ink-faint">
                                            #{r.reservation_id} ·{' '}
                                            {r.phone ?? 'Tanpa nomor HP'}
                                            {r.checked_out &&
                                                ` · check-out ${formatDate(r.checked_out)}`}
                                        </span>
                                    </span>
                                    <span className="text-right">
                                        <span className="block font-semibold whitespace-nowrap">
                                            {rupiah(r.balance)}
                                        </span>
                                        {r.balance !== r.initial && (
                                            <span className="text-ink-faint">
                                                dari {rupiah(r.initial)}
                                            </span>
                                        )}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
