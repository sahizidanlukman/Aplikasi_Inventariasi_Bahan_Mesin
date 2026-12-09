<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PermintaanMhs extends Model
{
    protected $table = 'permintaan_mhs';
    protected $primaryKey = 'id_permintaan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_permintaan',
        'nim',
        'id_pengajuan_dosen',
        'tanggal_permintaan',
        'tipe_ambil',
        'total_jatah',
        'jumlah',
        'sisa_ambil',
        'jatah_minus',
        'jenis_kompensasi',
        'kompensasi',
        'alasan_overlimit',
        'kelas',
        'sub_praktikum',
        'status',
        'catatan',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }

    public function pengajuanDosen(): BelongsTo
    {
        return $this->belongsTo(PengajuanDosen::class, 'id_pengajuan_dosen', 'id_pengajuan_dosen');
    }

    public function formPengambilan(): HasOne
    {
        return $this->hasOne(FormPengambilan::class, 'id_permintaan', 'id_permintaan');
    }
}
