<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Exceptions\FolioException;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly FolioService $folio,
        private readonly BookingService $bookings,
        private readonly ShiftService $shifts,
    ) {}

    /**
     * Catat pembayaran dan terbitkan kuitansi bernomor urut per properti.
     * Pembayaran pertama pada reservasi tentatif otomatis mengonfirmasinya.
     *
     * Setiap pembayaran terikat ke shift kasir yang terbuka di properti reservasi.
     *
     * @throws FolioException
     */
    public function record(Reservation $reservation, User $by, PaymentMethod $method, int $amount, ?string $bank = null, ?UploadedFile $proof = null): Payment
    {
        return DB::transaction(function () use ($reservation, $by, $method, $amount, $bank, $proof): Payment {
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if (in_array($locked->status, [ReservationStatus::Batal, ReservationStatus::NoShow], true)) {
                throw new FolioException("Pembayaran tidak dapat diterima untuk reservasi berstatus {$locked->status->label()}.");
            }
            if ($method === PaymentMethod::OtaPrepaid && ! $locked->source->isOta()) {
                throw new FolioException('Prabayar OTA hanya untuk reservasi dari OTA.');
            }

            $bank = $bank !== null ? trim($bank) : null;
            if ($method === PaymentMethod::Transfer && ($bank === null || $bank === '')) {
                throw new FolioException('Nama bank wajib diisi untuk pembayaran transfer.');
            }

            if ($amount <= 0) {
                throw new FolioException('Nominal pembayaran harus lebih dari nol.');
            }

            $balance = $this->folio->summary($locked)['balance'];
            if ($balance <= 0) {
                throw new FolioException('Tagihan sudah lunas.');
            }
            if ($amount > $balance) {
                throw new FolioException('Pembayaran melebihi sisa tagihan (Rp '.number_format($balance, 0, ',', '.').').');
            }

            // Dikunci sampai commit supaya shift tidak bisa ditutup di tengah pencatatan.
            $shift = $this->shifts->requireOpen($locked->property_id);

            $payment = Payment::create([
                'property_id' => $locked->property_id,
                'reservation_id' => $locked->id,
                'shift_id' => $shift->id,
                'method' => $method,
                'amount' => $amount,
                'bank' => $method === PaymentMethod::Transfer ? $bank : null,
                'proof_path' => $proof?->store("proofs/{$locked->property_id}", 'local'),
                'receipt_no' => $this->nextReceiptNumber($locked->property_id),
                'received_by' => $by->id,
            ]);

            if ($locked->status === ReservationStatus::Tentatif) {
                $this->bookings->transition($locked, ReservationStatus::Terkonfirmasi);
            }

            return $payment;
        });
    }

    /** Nomor urut tanpa celah per properti; baris urutan dikunci selama transaksi. */
    private function nextReceiptNumber(int $propertyId): int
    {
        DB::table('receipt_sequences')->insertOrIgnore(['property_id' => $propertyId, 'last_number' => 0]);

        $next = (int) DB::table('receipt_sequences')
            ->where('property_id', $propertyId)
            ->lockForUpdate()
            ->value('last_number') + 1;

        DB::table('receipt_sequences')->where('property_id', $propertyId)->update(['last_number' => $next]);

        return $next;
    }
}
