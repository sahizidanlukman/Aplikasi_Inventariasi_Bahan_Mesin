<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plp extends Model
{
    protected $table = 'plp';
    protected $primaryKey = 'nip';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['nip', 'id_user', 'lab'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function pengajuanPlps(): HasMany
    {
        return $this->hasMany(PengajuanPlp::class, 'nip_plp', 'nip');
    }

    public function pembelians(): HasMany
    {
        return $this->hasMany(Pembelian::class, 'nip_plp', 'nip');
    }
}
