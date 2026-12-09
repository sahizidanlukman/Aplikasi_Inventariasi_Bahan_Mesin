<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FormPengambilan extends Model
{
    protected $table = 'form_pengambilan';
    protected $primaryKey = 'id_form';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_form',
        'id_permintaan',
        'nip_dosen',
        'nip_teknisi',
        'nomor_form',
        'tanggal_ambil',
        'status_serah_terima',
        'catatan',
    ];

    public function permintaanMhs(): BelongsTo
    {
        return $this->belongsTo(PermintaanMhs::class, 'id_permintaan', 'id_permintaan');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'nip_dosen', 'nip');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Teknisi::class, 'nip_teknisi', 'nip');
    }

    public function barangs(): BelongsToMany
    {
        return $this->belongsToMany(Barang::class, 'detail_pengambilan', 'id_form', 'kode_barang')
            ->withPivot(['jumlah_diambil', 'kondisi_barang']);
    }
}
