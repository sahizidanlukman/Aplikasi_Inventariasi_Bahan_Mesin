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
        // Menyatakan "mencukupi" tidak membutuhkan harga.
        $aturanHarga = $this->routeIs('plp.pengajuan.mencukupi')
            ? ['nullable', 'numeric', 'min:0']
            : ['required', 'numeric', 'min:0'];

        return [
            'kode_barang' => ['required', 'string', 'exists:barang,kode_barang'],
            'toleransi' => ['required', 'integer', 'min:0', 'max:100000'],
            'minimum_baru' => ['required', 'integer', 'min:0'],
            'harga_satuan' => $aturanHarga,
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
            'toleransi.integer' => 'Toleransi gagal potong harus berupa bilangan bulat (jumlah satuan beli).',
            'toleransi.min' => 'Toleransi gagal potong tidak boleh negatif.',
            'toleransi.max' => 'Toleransi gagal potong terlalu besar.',
            'minimum_baru.required' => 'Stok minimum wajib diisi.',
            'minimum_baru.integer' => 'Stok minimum harus berupa bilangan bulat.',
            'minimum_baru.min' => 'Stok minimum tidak boleh negatif.',
            'harga_satuan.required' => 'Harga satuan wajib diisi sebelum mengajukan.',
            'harga_satuan.numeric' => 'Harga satuan harus berupa angka.',
            'harga_satuan.min' => 'Harga satuan tidak boleh bernilai negatif.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}