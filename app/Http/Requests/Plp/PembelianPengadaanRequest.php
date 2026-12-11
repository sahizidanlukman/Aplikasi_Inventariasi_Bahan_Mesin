<?php

namespace App\Http\Requests\Plp;

use Illuminate\Foundation\Http\FormRequest;

class PembelianPengadaanRequest extends FormRequest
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
        if ($this->routeIs('plp.pembelian.terima')) {
            return [
                'tanggal_diterima' => ['required', 'date', 'before_or_equal:today'],
            ];
        }

        return [
            'id_pengajuan_plp' => ['required', 'string', 'exists:pengajuan_plp,id_pengajuan_plp'],
            'tanggal_pembelian' => ['required', 'date', 'before_or_equal:today'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.jumlah_dibeli' => ['required', 'integer', 'min:1'],
            'item.*.satuan' => ['required', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_pengajuan_plp.required' => 'Pengajuan yang dibeli wajib dipilih.',
            'id_pengajuan_plp.exists' => 'Pengajuan tidak ditemukan.',
            'tanggal_pembelian.required' => 'Tanggal pembelian wajib diisi.',
            'tanggal_pembelian.before_or_equal' => 'Tanggal pembelian tidak boleh di masa depan.',
            'item.required' => 'Data bahan yang dibeli wajib diisi.',
            'item.*.jumlah_dibeli.required' => 'Jumlah dibeli wajib diisi.',
            'item.*.jumlah_dibeli.integer' => 'Jumlah dibeli harus berupa bilangan bulat.',
            'item.*.jumlah_dibeli.min' => 'Jumlah dibeli minimal 1.',
            'item.*.satuan.required' => 'Satuan wajib diisi.',
            'item.*.satuan.max' => 'Satuan maksimal 30 karakter.',
            'tanggal_diterima.required' => 'Tanggal diterima wajib diisi.',
            'tanggal_diterima.date' => 'Tanggal diterima tidak valid.',
            'tanggal_diterima.before_or_equal' => 'Tanggal diterima tidak boleh di masa depan.',
        ];
    }
}