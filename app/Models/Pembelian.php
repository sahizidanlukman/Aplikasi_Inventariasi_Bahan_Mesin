<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pembelian extends Model
{
    protected $table = 'pembelian';
    protected $primaryKey = 'id_pembelian';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_pembelian',
        'id_pengajuan_plp',
        'nip_plp',
        'tanggal_pembelian',
        'tanggal_diterima',
    ];

    public function pengajuanPlp(): BelongsTo
    {
        return $this->belongsTo(PengajuanPlp::class, 'id_pengajuan_plp', 'id_pengajuan_plp');
    }

    public function plp(): BelongsTo
    {
        return $this->belongsTo(Plp::class, 'nip_plp', 'nip');
    }

    public function barangs(): BelongsToMany
    {
        return $this->belongsToMany(Barang::class, 'detail_pembelian', 'id_pembelian', 'kode_barang')
            ->withPivot(['jumlah_dibeli', 'satuan']);
    }
}
