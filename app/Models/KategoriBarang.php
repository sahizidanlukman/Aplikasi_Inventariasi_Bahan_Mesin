<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriBarang extends Model
{
    protected $table = 'kategori_barang';
    protected $primaryKey = 'kode_kategori';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['kode_kategori', 'nama_kategori', 'deskripsi'];

    public function barangs(): HasMany
    {
        return $this->hasMany(Barang::class, 'kode_kategori', 'kode_kategori');
    }
}
