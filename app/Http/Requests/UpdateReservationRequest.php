<?php

namespace App\Http\Requests;

use App\Enums\ReservationSource;
use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reservation = $this->route('reservation');

        return $reservation instanceof Reservation
            && ($this->user()?->canAccessProperty($reservation->property_id) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $ota = collect(ReservationSource::cases())->filter->isOta()->map->value->all();

        return [
            'source' => ['required', Rule::enum(ReservationSource::class)],
            'ota_ref' => ['nullable', 'string', 'max:60', Rule::requiredIf(fn () => in_array($this->input('source'), $ota, true))],
            'adults' => ['required', 'integer', 'between:1,20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['source' => 'sumber', 'ota_ref' => 'nomor booking OTA', 'adults' => 'jumlah tamu', 'notes' => 'catatan'];
    }
}
