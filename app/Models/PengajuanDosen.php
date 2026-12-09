<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanDosen extends Model
{
    protected $table = 'pengajuan_dosen';
    protected $primaryKey = 'id_pengajuan_dosen';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_pengajuan_dosen',
        'nip_dosen',
        'kode_matkul',
        'nip_plp',
        'id_pengajuan_plp',
        'tanggal_pengajuan',
        'jenis_pengajuan',
        'kelas',
        'sub_praktikum',
        'lab',
        'ukuran_pcs',
        'ukuran_per_mhs',
        'jml_mhs',
        'status',
        'keputusan',
        'alasan_ditolak',
        'tanggal_keputusan',
        'catatan',
    ];

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'nip_dosen', 'nip');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MasterMatkul::class, 'kode_matkul', 'kode');
    }

    public function plp(): BelongsTo
    {
        return $this->belongsTo(Plp::class, 'nip_plp', 'nip');
    }

    public function pengajuanPlp(): BelongsTo
    {
        return $this->belongsTo(PengajuanPlp::class, 'id_pengajuan_plp', 'id_pengajuan_plp');
    }

    public function barangs(): BelongsToMany
    {
        return $this->belongsToMany(Barang::class, 'detail_pengajuan_dosen', 'id_pengajuan_dosen', 'kode_barang')
            ->withPivot('jumlah_diminta');
    }

    public function permintaanMhs(): HasMany
    {
        return $this->hasMany(PermintaanMhs::class, 'id_pengajuan_dosen', 'id_pengajuan_dosen');
    }
}
