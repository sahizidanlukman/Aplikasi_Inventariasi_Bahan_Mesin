<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class SimpanPermintaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'id_pengajuan_dosen' => ['required', 'string', 'max:30', 'exists:pengajuan_dosen,id_pengajuan_dosen'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'sub_praktikum' => ['nullable', 'string', 'max:100'],
            'keperluan' => ['required', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_pengajuan_dosen.required' => 'Pilih mata kuliah praktikum terlebih dahulu.',
            'id_pengajuan_dosen.exists' => 'Pengajuan praktikum yang dipilih tidak valid.',
            'jumlah.required' => 'Jumlah kebutuhan wajib diisi.',
            'jumlah.numeric' => 'Jumlah kebutuhan harus berupa angka.',
            'jumlah.gt' => 'Jumlah kebutuhan harus lebih dari 0.',
            'keperluan.required' => 'Keperluan / jobsheet wajib diisi.',
            'keperluan.max' => 'Keperluan maksimal 500 karakter.',
        ];
    }
}