<?php

namespace App\Http\Requests\Plp;

use Illuminate\Foundation\Http\FormRequest;

class KeputusanPengajuanDosenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'catatan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string'], // hanya untuk mempertahankan filter saat redirect
            'minimum' => ['nullable', 'array'],
            'minimum.*' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'minimum.*.integer' => 'Stok minimum baru harus berupa bilangan bulat.',
            'minimum.*.min' => 'Stok minimum baru tidak boleh negatif.',
        ];
    }
}