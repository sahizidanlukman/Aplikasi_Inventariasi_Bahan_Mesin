<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    protected $table = 'barang';
    protected $primaryKey = 'kode_barang';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kode_barang',
        'kode_kategori',
        'nama',
        'ukuran',
        'spesifikasi',
        'satuan',
        'satuan_pakai',
        'ukuran_pcs',
        'minimum',
        'stok',
        'lab',
        'foto',
        'harga_satuan',
        'harga_diperbarui',
        'catatan_harga',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriBarang::class, 'kode_kategori', 'kode_kategori');
    }

    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'kode_barang', 'kode_barang');
    }

    public function isLowStock(): bool
    {
        return (int) $this->stok < (int) $this->minimum;
    }

    public function satuanPakai(): string
    {
        return $this->satuan_pakai ?: $this->satuan;
    }
}
