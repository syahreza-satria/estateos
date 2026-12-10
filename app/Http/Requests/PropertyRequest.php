<?php

namespace App\Http\Requests;

use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(PropertyType::class)],
            'address' => ['nullable', 'string', 'max:500'],
            'checkin_time' => ['required', 'date_format:H:i'],
            'checkout_time' => ['required', 'date_format:H:i'],
            'tax_percent' => ['required', 'numeric', 'between:0,100'],
            'service_percent' => ['required', 'numeric', 'between:0,100'],
            'price_includes_tax' => ['required', 'boolean'],
            'discount_limit_percent' => ['sometimes', 'numeric', 'between:0,100'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama properti',
            'type' => 'jenis',
            'address' => 'alamat',
            'checkin_time' => 'jam check-in',
            'checkout_time' => 'jam check-out',
            'tax_percent' => 'pajak',
            'service_percent' => 'service charge',
            'discount_limit_percent' => 'batas diskon',
        ];
    }
}
