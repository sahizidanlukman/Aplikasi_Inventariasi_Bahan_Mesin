<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpname extends Model
{
    protected $table = 'stock_opname';
    protected $primaryKey = 'id_opname';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_opname',
        'kode_barang',
        'nip_teknisi',
        'nip_plp',
        'tanggal_opname',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'kondisi',
        'catatan',
        'status',
        'catatan_plp',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode_barang');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Teknisi::class, 'nip_teknisi', 'nip');
    }

    public function plp(): BelongsTo
    {
        return $this->belongsTo(Plp::class, 'nip_plp', 'nip');
    }
}
