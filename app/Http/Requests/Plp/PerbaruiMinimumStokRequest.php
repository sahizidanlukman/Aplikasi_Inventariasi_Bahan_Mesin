<?php

namespace App\Http\Requests\Plp;

use Illuminate\Foundation\Http\FormRequest;

class PerbaruiMinimumStokRequest extends FormRequest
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
            'minimum' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'minimum.required' => 'Nilai stok minimum wajib diisi.',
            'minimum.integer' => 'Nilai stok minimum harus berupa bilangan bulat.',
            'minimum.min' => 'Nilai stok minimum tidak boleh bernilai negatif.',
        ];
    }
}
