<?php

namespace App\Http\Requests\Plp;

use Illuminate\Foundation\Http\FormRequest;

class AjukanPengadaanRequest extends FormRequest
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
        $maxToleransi = $this->input('tipe_toleransi', 'persen') === 'satuan' ? 'max:10000' : 'max:100';

        return [
            'kode_barang' => ['required', 'string', 'exists:barang,kode_barang'],
            'tipe_toleransi' => ['nullable', 'in:persen,satuan'],
            'toleransi' => ['required', 'numeric', 'min:0', $maxToleransi],
            'minimum_baru' => ['required', 'integer', 'min:0'],
            'harga_satuan' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_barang.required' => 'Bahan yang diajukan wajib dipilih.',
            'kode_barang.exists' => 'Bahan yang dipilih tidak ditemukan.',
            'toleransi.required' => 'Toleransi gagal potong wajib diisi.',
            'toleransi.numeric' => 'Toleransi gagal potong harus berupa angka.',
            'toleransi.min' => 'Toleransi gagal potong tidak boleh negatif.',
            'toleransi.max' => 'Toleransi gagal potong maksimal 100%.',
            'minimum_baru.required' => 'Stok minimum wajib diisi.',
            'minimum_baru.integer' => 'Stok minimum harus berupa bilangan bulat.',
            'minimum_baru.min' => 'Stok minimum tidak boleh negatif.',
            'harga_satuan.required' => 'Harga satuan wajib diisi sebelum mengajukan.',
            'harga_satuan.numeric' => 'Harga satuan harus berupa angka.',
            'harga_satuan.min' => 'Harga satuan tidak boleh bernilai negatif.',
        ];
    }
}