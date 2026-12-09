<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';
    protected $primaryKey = 'id_pengeluaran';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_pengeluaran',
        'nip_teknisi',
        'tanggal_keluar',
        'keperluan',
        'catatan',
        'dicek_plp',
    ];

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Teknisi::class, 'nip_teknisi', 'nip');
    }

    public function barangs(): BelongsToMany
    {
        return $this->belongsToMany(Barang::class, 'detail_pengeluaran', 'id_pengeluaran', 'kode_barang')
            ->withPivot(['jumlah_keluar', 'gagal_potong']);
    }
}
