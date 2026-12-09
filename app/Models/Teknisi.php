<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teknisi extends Model
{
    protected $table = 'teknisi';
    protected $primaryKey = 'nip';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['nip', 'id_user', 'lab'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function pemasukans(): HasMany
    {
        return $this->hasMany(Pemasukan::class, 'nip_teknisi', 'nip');
    }

    public function pengeluarans(): HasMany
    {
        return $this->hasMany(Pengeluaran::class, 'nip_teknisi', 'nip');
    }

    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'nip_teknisi', 'nip');
    }
}
