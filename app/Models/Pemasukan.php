<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pemasukan extends Model
{
    protected $table = 'pemasukan';
    protected $primaryKey = 'id_pemasukan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_pemasukan',
        'nip_teknisi',
        'tanggal_masuk',
        'sumber_masuk',
        'catatan',
        'dicek_plp',
    ];

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Teknisi::class, 'nip_teknisi', 'nip');
    }

    public function barangs(): BelongsToMany
    {
        return $this->belongsToMany(Barang::class, 'detail_pemasukan', 'id_pemasukan', 'kode_barang')
            ->withPivot('jumlah_masuk');
    }
}
