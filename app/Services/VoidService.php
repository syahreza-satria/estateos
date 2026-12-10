<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\FolioException;
use App\Models\CashDeposit;
use App\Models\CashExpense;
use App\Models\FolioItem;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi folio, pembayaran, dan kas hanya lewat void beralasan, tidak pernah hapus.
 * Void yang menggerakkan uang tunai dicatat di shift yang sedang terbuka (void_shift_id).
 * Resepsionis mengajukan void; owner menyetujui (atau langsung mem-void sendiri).
 * Baris yang di-void tetap tersimpan dan tampil di folio/laporan.
 */
class VoidService
{
    public function __construct(
        private readonly FolioService $folio,
        private readonly ShiftService $shifts,
    ) {}

    /** Resepsionis: ajukan void, menunggu persetujuan owner. */
    public function request(FolioItem|Payment|CashExpense|CashDeposit $record, User $by, string $reason): void
    {
        $this->transaction($record, function (FolioItem|Payment|CashExpense|CashDeposit $fresh) use ($by, $reason): void {
            if ($fresh->hasVoidRequest()) {
                throw new FolioException('Pengajuan void untuk baris ini sudah menunggu persetujuan owner.');
            }

            $fresh->forceFill([
                'void_requested_at' => now(),
                'void_requested_by' => $by->id,
                'void_reason' => $this->reason($reason),
            ])->save();
        });
    }

    /** Owner: void langsung (atau menolak diskon yang menunggu persetujuan). */
    public function void(FolioItem|Payment|CashExpense|CashDeposit $record, User $owner, string $reason): void
    {
        $this->assertOwner($owner);

        $this->transaction($record, function (FolioItem|Payment|CashExpense|CashDeposit $fresh) use ($owner, $reason): void {
            $fresh->forceFill($this->voidColumns($fresh, $owner, $this->reason($reason)))->save();
        });
    }

    /** Owner: setujui pengajuan void resepsionis. */
    public function approve(FolioItem|Payment|CashExpense|CashDeposit $record, User $owner): void
    {
        $this->assertOwner($owner);

        $this->transaction($record, function (FolioItem|Payment|CashExpense|CashDeposit $fresh) use ($owner): void {
            if (! $fresh->hasVoidRequest()) {
                throw new FolioException('Tidak ada pengajuan void untuk baris ini.');
            }

            $fresh->forceFill($this->voidColumns($fresh, $owner, (string) $fresh->void_reason))->save();
        });
    }

    /** Owner: tolak pengajuan void; baris tetap berlaku. */
    public function reject(FolioItem|Payment|CashExpense|CashDeposit $record, User $owner): void
    {
        $this->assertOwner($owner);

        $this->transaction($record, function (FolioItem|Payment|CashExpense|CashDeposit $fresh): void {
            if (! $fresh->hasVoidRequest()) {
                throw new FolioException('Tidak ada pengajuan void untuk baris ini.');
            }

            $fresh->forceFill(['void_requested_at' => null, 'void_requested_by' => null, 'void_reason' => null])->save();
        });
    }

    /**
     * @param  callable(FolioItem|Payment|CashExpense|CashDeposit): void  $change
     */
    private function transaction(FolioItem|Payment|CashExpense|CashDeposit $record, callable $change): void
    {
        DB::transaction(function () use ($record, $change): void {
            if ($record instanceof FolioItem || $record instanceof Payment) {
                $reservation = Reservation::query()->lockForUpdate()->findOrFail($record->reservation_id);
                $this->folio->assertEditable($reservation);
            }

            $fresh = match (true) {
                $record instanceof FolioItem => FolioItem::query()->lockForUpdate()->findOrFail($record->id),
                $record instanceof Payment => Payment::query()->lockForUpdate()->findOrFail($record->id),
                $record instanceof CashExpense => CashExpense::query()->lockForUpdate()->findOrFail($record->id),
                default => CashDeposit::query()->lockForUpdate()->findOrFail($record->id),
            };

            if ($fresh->isVoided()) {
                throw new FolioException('Baris ini sudah di-void.');
            }
            if ($fresh instanceof FolioItem && ! $fresh->isVoidable()) {
                throw new FolioException('Biaya kamar tidak dapat di-void manual. Ubah kamar atau tanggal reservasi.');
            }
            if ($fresh instanceof CashDeposit && $fresh->received_at !== null) {
                throw new FolioException('Setoran yang sudah diterima owner tidak dapat di-void.');
            }

            $change($fresh);
        }, 3);
    }

    /** @return array<string, mixed> */
    private function voidColumns(FolioItem|Payment|CashExpense|CashDeposit $record, User $owner, string $reason): array
    {
        $columns = ['voided_at' => now(), 'voided_by' => $owner->id, 'void_reason' => $reason];

        $movesCash = $record instanceof CashExpense
            || $record instanceof CashDeposit
            || ($record instanceof Payment && $record->method === PaymentMethod::Tunai && $record->shift_id !== null);

        if ($movesCash) {
            $columns['void_shift_id'] = $this->shifts->requireOpen($record->property_id)->id;
        }

        return $columns;
    }

    private function reason(string $reason): string
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            throw new FolioException('Alasan void wajib diisi.');
        }

        return mb_substr($reason, 0, 500);
    }

    private function assertOwner(User $user): void
    {
        if (! $user->isOwner()) {
            throw new FolioException('Hanya owner yang dapat menyetujui atau melakukan void.');
        }
    }
}
