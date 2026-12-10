<?php

namespace App\Http\Requests;

use App\Models\ReservationRoom;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RescheduleStayRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stay = $this->route('reservation_room');

        return $stay instanceof ReservationRoom
            && ($this->user()?->canAccessProperty($stay->property_id) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $stay = $this->route('reservation_room');

        return [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('property_id', $stay instanceof ReservationRoom ? $stay->property_id : null)],
            'check_in' => ['required', 'date_format:Y-m-d'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $stay = $this->route('reservation_room');
                if (! $stay instanceof ReservationRoom || $validator->errors()->hasAny(['check_in', 'check_out'])) {
                    return;
                }
                // Tanggal check-in lama (yang sudah lewat) boleh dipertahankan; tanggal baru tidak boleh di masa lalu.
                if ($this->checkIn()->lt(CarbonImmutable::today()) && ! $this->checkIn()->isSameDay($stay->check_in)) {
                    $validator->errors()->add('check_in', 'Tanggal check-in tidak boleh sebelum hari ini.');
                }
                if ($this->checkIn()->diffInDays($this->checkOut()) > StoreReservationRequest::MAX_NIGHTS) {
                    $validator->errors()->add('check_out', 'Lama menginap maksimal '.StoreReservationRequest::MAX_NIGHTS.' malam.');
                }
            },
        ];
    }

    public function checkIn(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('check_in')->toString())->startOfDay();
    }

    public function checkOut(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('check_out')->toString())->startOfDay();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['room_id' => 'kamar', 'check_in' => 'tanggal check-in', 'check_out' => 'tanggal check-out'];
    }
}
