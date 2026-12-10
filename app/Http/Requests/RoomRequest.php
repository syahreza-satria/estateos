<?php

namespace App\Http\Requests;

use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $room = $this->route('room');
        $property = $this->route('property');
        $propertyId = $room instanceof Room
            ? $room->property_id
            : ($property instanceof Property ? $property->id : null);

        return [
            'room_type_id' => [
                'required', 'integer',
                Rule::exists('room_types', 'id')->where('property_id', $propertyId),
            ],
            'number' => [
                'required', 'string', 'max:20',
                Rule::unique('rooms', 'number')
                    ->where('property_id', $propertyId)
                    ->ignore($room instanceof Room ? $room->id : null),
            ],
            'floor' => ['nullable', 'integer', 'between:-5,100'],
            'status' => ['required', Rule::enum(RoomStatus::class)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['room_type_id' => 'tipe kamar', 'number' => 'nomor kamar', 'floor' => 'lantai'];
    }
}
