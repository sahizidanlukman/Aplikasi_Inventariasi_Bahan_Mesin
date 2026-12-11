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
        $rules = [
            'catatan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string'], // hanya untuk mempertahankan filter saat redirect
        ];

        if ($this->routeIs('plp.tinjau.tolak')) {
            $rules['alasan_ditolak'] = ['required', 'string', 'min:5', 'max:1000'];
        } else {
            $rules['minimum'] = ['nullable', 'array'];
            $rules['minimum.*'] = ['nullable', 'integer', 'min:0'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan_ditolak.required' => 'Alasan penolakan wajib diisi.',
            'alasan_ditolak.min' => 'Alasan penolakan minimal 5 karakter.',
            'minimum.*.integer' => 'Stok minimum baru harus berupa bilangan bulat.',
            'minimum.*.min' => 'Stok minimum baru tidak boleh negatif.',
        ];
    }
}