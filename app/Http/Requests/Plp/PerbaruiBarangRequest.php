<?php

namespace App\Http\Requests\Plp;

use Illuminate\Foundation\Http\FormRequest;

class PerbaruiBarangRequest extends FormRequest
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
            'kode_kategori' => ['required', 'string', 'max:10', 'exists:kategori_barang,kode_kategori'],
            'nama' => ['required', 'string', 'max:150'],
            'ukuran' => ['required', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:30'],
            'ukuran_pcs' => ['nullable', 'numeric', 'min:0'],
            'minimum' => ['required', 'integer', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'lab' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_kategori.required' => 'Kategori barang wajib dipilih.',
            'kode_kategori.exists' => 'Kategori barang yang dipilih tidak ditemukan.',
            'nama.required' => 'Nama barang wajib diisi.',
            'ukuran.required' => 'Ukuran barang wajib diisi.',
            'satuan.required' => 'Satuan barang wajib diisi.',
            'ukuran_pcs.numeric' => 'Ukuran per pcs harus berupa angka.',
            'ukuran_pcs.min' => 'Ukuran per pcs tidak boleh bernilai negatif.',
            'minimum.required' => 'Stok minimum wajib diisi.',
            'minimum.integer' => 'Stok minimum harus berupa bilangan bulat.',
            'minimum.min' => 'Stok minimum tidak boleh bernilai negatif.',
            'stok.required' => 'Jumlah stok wajib diisi.',
            'stok.integer' => 'Jumlah stok harus berupa bilangan bulat.',
            'stok.min' => 'Jumlah stok tidak boleh bernilai negatif.',
            'lab.required' => 'Nama laboratorium wajib diisi.',
        ];
    }
}
