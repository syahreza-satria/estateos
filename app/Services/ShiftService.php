<?php

namespace App\Services;

use App\Enums\DepositMethod;
use App\Enums\PaymentMethod;
use App\Exceptions\FolioException;
use App\Models\CashDeposit;
use App\Models\CashExpense;
use App\Models\Payment;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Shift kasir (satu laci per properti) dan pergerakan kas.
 *
 *   expected_cash = opening_cash + tunai masuk - tunai keluar
 *   tunai masuk  = pembayaran tunai di shift ini + void pengeluaran/setoran yang uangnya kembali
 *   tunai keluar = pengeluaran + setoran di shift ini + pengembalian void pembayaran tunai
 */
class ShiftService
{
    public function current(int $propertyId, bool $lock = false): ?Shift
    {
        return Shift::query()
            ->where('property_id', $propertyId)
            ->where('open_flag', 1)
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first();
    }

    /** @throws FolioException */
    public function requireOpen(int $propertyId): Shift
    {
        return $this->current($propertyId, lock: true)
            ?? throw new FolioException('Belum ada shift kasir yang terbuka di properti ini. Buka shift terlebih dahulu di menu Kas.');
    }

    public function open(int $propertyId, User $by, int $openingCash): Shift
    {
        if ($openingCash < 0) {
            throw new FolioException('Modal awal tidak boleh negatif.');
        }

        try {
            return Shift::create([
                'property_id' => $propertyId,
                'user_id' => $by->id,
                'opened_at' => now(),
                'opening_cash' => $openingCash,
                'open_flag' => 1,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new FolioException('Sudah ada shift yang terbuka di properti ini. Tutup dulu sebelum membuka yang baru.');
        }
    }

    /**
     * @return array{
     *   opening: int, cash_payments: int, returned: int, expenses: int, deposits: int, refunds: int,
     *   cash_in: int, cash_out: int, expected: int, noncash: array<string, int>
     * }
     */
    public function summary(Shift $shift): array
    {
        $tunai = PaymentMethod::Tunai->value;

        // Dihitung di shift tempat terjadinya, termasuk yang kemudian di-void.
        $cashPayments = (int) Payment::query()->where('shift_id', $shift->id)->where('method', $tunai)->sum('amount');
        $expenses = (int) CashExpense::query()->where('shift_id', $shift->id)->sum('amount');
        $deposits = (int) CashDeposit::query()->where('shift_id', $shift->id)->sum('amount');

        // Pembalikan oleh void yang disetujui selama shift ini.
        $refunds = (int) Payment::query()->where('void_shift_id', $shift->id)->where('method', $tunai)->sum('amount');
        $returned = (int) CashExpense::query()->where('void_shift_id', $shift->id)->sum('amount')
            + (int) CashDeposit::query()->where('void_shift_id', $shift->id)->sum('amount');

        $noncash = Payment::query()
            ->where('shift_id', $shift->id)
            ->where('method', '!=', $tunai)
            ->whereNull('voided_at')
            ->toBase()
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method')
            ->map(fn ($total) => (int) $total)
            ->all();

        $in = $cashPayments + $returned;
        $out = $expenses + $deposits + $refunds;

        return [
            'opening' => $shift->opening_cash,
            'cash_payments' => $cashPayments,
            'returned' => $returned,
            'expenses' => $expenses,
            'deposits' => $deposits,
            'refunds' => $refunds,
            'cash_in' => $in,
            'cash_out' => $out,
            'expected' => $shift->opening_cash + $in - $out,
            'noncash' => $noncash,
        ];
    }

    /** Tutup shift: bandingkan kas dihitung dengan kas seharusnya; selisih wajib bercatatan. */
    public function close(Shift $shift, User $by, int $countedCash, ?string $note = null): Shift
    {
        return DB::transaction(function () use ($shift, $by, $countedCash, $note): Shift {
            // Baris shift dikunci lebih dulu: pembayaran yang sedang berjalan menunggu atau ditolak.
            $locked = Shift::query()->lockForUpdate()->findOrFail($shift->id);

            if (! $locked->isOpen()) {
                throw new FolioException('Shift ini sudah ditutup.');
            }
            if ($countedCash < 0) {
                throw new FolioException('Kas dihitung tidak boleh negatif.');
            }

            $expected = $this->summary($locked)['expected'];
            $difference = $countedCash - $expected;
            $note = trim((string) $note);

            if ($difference !== 0 && $note === '') {
                throw new FolioException('Ada selisih Rp '.number_format($difference, 0, ',', '.').'. Catatan wajib diisi.');
            }

            $locked->update([
                'closed_at' => now(),
                'closed_by' => $by->id,
                'counted_cash' => $countedCash,
                'expected_cash' => $expected,
                'difference' => $difference,
                'note' => $note === '' ? null : mb_substr($note, 0, 1000),
                'open_flag' => null,
            ]);

            return $locked;
        }, 3);
    }

    public function addExpense(Shift $shift, User $by, int $amount, string $description): CashExpense
    {
        $description = trim($description);
        if ($description === '') {
            throw new FolioException('Keterangan pengeluaran wajib diisi.');
        }

        return $this->withdraw($shift, $amount, fn (Shift $locked) => CashExpense::create([
            'property_id' => $locked->property_id,
            'shift_id' => $locked->id,
            'amount' => $amount,
            'description' => mb_substr($description, 0, 255),
            'created_by' => $by->id,
        ]));
    }

    public function addDeposit(Shift $shift, User $by, int $amount, DepositMethod $method, string $recipient): CashDeposit
    {
        $recipient = trim($recipient);
        if ($recipient === '') {
            throw new FolioException('Nama penerima setoran wajib diisi.');
        }

        return $this->withdraw($shift, $amount, fn (Shift $locked) => CashDeposit::create([
            'property_id' => $locked->property_id,
            'shift_id' => $locked->id,
            'amount' => $amount,
            'method' => $method,
            'recipient' => mb_substr($recipient, 0, 100),
            'created_by' => $by->id,
        ]));
    }

    /** Owner mengonfirmasi uang setoran sudah diterima. */
    public function confirmDeposit(CashDeposit $deposit, User $owner): void
    {
        if (! $owner->isOwner()) {
            throw new FolioException('Hanya owner yang dapat mengonfirmasi setoran.');
        }

        DB::transaction(function () use ($deposit, $owner): void {
            $fresh = CashDeposit::query()->lockForUpdate()->findOrFail($deposit->id);

            if ($fresh->isVoided() || $fresh->hasVoidRequest()) {
                throw new FolioException('Setoran yang di-void atau diajukan void tidak dapat diterima.');
            }
            if ($fresh->received_at !== null) {
                throw new FolioException('Setoran ini sudah dikonfirmasi.');
            }

            $fresh->update(['received_by' => $owner->id, 'received_at' => now()]);
        });
    }

    /**
     * Uang keluar dari laci: shift harus terbuka dan kasnya cukup.
     *
     * @template T
     *
     * @param  callable(Shift): T  $create
     * @return T
     */
    private function withdraw(Shift $shift, int $amount, callable $create): mixed
    {
        return DB::transaction(function () use ($shift, $amount, $create) {
            $locked = Shift::query()->lockForUpdate()->findOrFail($shift->id);

            if (! $locked->isOpen()) {
                throw new FolioException('Shift ini sudah ditutup.');
            }
            if ($amount <= 0) {
                throw new FolioException('Nominal harus lebih dari nol.');
            }

            $available = $this->summary($locked)['expected'];
            if ($amount > $available) {
                throw new FolioException('Nominal melebihi kas di laci (Rp '.number_format($available, 0, ',', '.').').');
            }

            return $create($locked);
        }, 3);
    }
}
