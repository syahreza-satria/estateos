<?php

namespace App\Http\Requests;

use App\Models\Property;
use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $roomType = $this->route('room_type');
        $property = $this->route('property');
        $propertyId = $roomType instanceof RoomType
            ? $roomType->property_id
            : ($property instanceof Property ? $property->id : null);

        return [
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('room_types', 'name')
                    ->where('property_id', $propertyId)
                    ->ignore($roomType instanceof RoomType ? $roomType->id : null),
            ],
            'capacity' => ['required', 'integer', 'between:1,20'],
            'base_rate' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nama tipe', 'capacity' => 'kapasitas', 'base_rate' => 'harga dasar'];
    }
}
