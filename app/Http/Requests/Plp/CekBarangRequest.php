<?php

namespace App\Http\Requests\Plp;

use Illuminate\Foundation\Http\FormRequest;

class CekBarangRequest extends FormRequest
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
        if ($this->routeIs('plp.cek_barang.opname.tolak')) {
            return [
                'catatan_plp' => ['required', 'string', 'min:5', 'max:1000'],
            ];
        }

        return [
            'catatan_plp' => ['nullable', 'string', 'max:1000'],
            'timpa_stok' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_plp.required' => 'Alasan penolakan opname wajib diisi.',
            'catatan_plp.min' => 'Alasan penolakan minimal 5 karakter.',
            'catatan_plp.max' => 'Catatan PLP maksimal 1000 karakter.',
        ];
    }
}