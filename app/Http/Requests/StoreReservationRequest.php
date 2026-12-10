<?php

namespace App\Http\Requests;

use App\Enums\ReservationSource;
use App\Support\CurrentProperty;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReservationRequest extends FormRequest
{
    public const MAX_NIGHTS = 90;

    public function authorize(): bool
    {
        return $this->user() !== null && CurrentProperty::get($this) !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $propertyId = CurrentProperty::get($this)?->id;
        $ota = collect(ReservationSource::cases())->filter->isOta()->map->value->all();

        return [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('property_id', $propertyId)],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'source' => ['required', Rule::enum(ReservationSource::class)],
            'ota_ref' => ['nullable', 'string', 'max:60', Rule::requiredIf(fn () => in_array($this->input('source'), $ota, true))],
            'adults' => ['required', 'integer', 'between:1,20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['check_in', 'check_out'])) {
                    return;
                }
                $nights = CarbonImmutable::parse($this->string('check_in')->toString())
                    ->diffInDays(CarbonImmutable::parse($this->string('check_out')->toString()));
                if ($nights > self::MAX_NIGHTS) {
                    $validator->errors()->add('check_out', 'Lama menginap maksimal '.self::MAX_NIGHTS.' malam.');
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
        return [
            'room_id' => 'kamar',
            'check_in' => 'tanggal check-in',
            'check_out' => 'tanggal check-out',
            'guest_name' => 'nama tamu',
            'guest_phone' => 'nomor HP',
            'source' => 'sumber',
            'ota_ref' => 'nomor booking OTA',
            'adults' => 'jumlah tamu',
            'notes' => 'catatan',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'check_in.after_or_equal' => 'Tanggal check-in tidak boleh sebelum hari ini.',
            'check_out.after' => 'Tanggal check-out harus setelah check-in.',
            'guest_phone.regex' => 'Nomor HP tidak valid.',
            'ota_ref.required' => 'Nomor booking OTA wajib diisi untuk sumber ini.',
        ];
    }
}
