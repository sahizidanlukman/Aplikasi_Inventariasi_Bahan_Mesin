<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanPlp extends Model
{
    protected $table = 'pengajuan_plp';
    protected $primaryKey = 'id_pengajuan_plp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_pengajuan_plp',
        'nip_plp',
        'nip_kalab',
        'tanggal_pengajuan',
        'jenis_pengajuan',
        'minimum_baru',
        'stok_saat_itu',
        'pesan',
        'harga_satuan',
        'pesan_tambahan',
        'status',
        'status_persetujuan',
        'tanggal_persetujuan',
        'catatan',
        'catatan_kalab',
        'nip_kajur',
        'keputusan_kajur',
        'tanggal_keputusan_kajur',
        'catatan_kajur',
    ];

    public function plp(): BelongsTo
    {
        return $this->belongsTo(Plp::class, 'nip_plp', 'nip');
    }

    public function kalab(): BelongsTo
    {
        return $this->belongsTo(Kalab::class, 'nip_kalab', 'nip');
    }

    public function kajur(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'nip_kajur', 'nip');
    }

    public function pengajuanDosens(): HasMany
    {
        return $this->hasMany(PengajuanDosen::class, 'id_pengajuan_plp', 'id_pengajuan_plp');
    }

    public function pembelians(): HasMany
    {
        return $this->hasMany(Pembelian::class, 'id_pengajuan_plp', 'id_pengajuan_plp');
    }
}
