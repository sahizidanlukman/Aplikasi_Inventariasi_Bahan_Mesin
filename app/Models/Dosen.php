<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dosen extends Model
{
    protected $table = 'dosen';
    protected $primaryKey = 'nip';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['nip', 'id_user', 'id_jabatan', 'prodi', 'lab'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'id_jabatan', 'id_jabatan');
    }

    public function kalab(): HasOne
    {
        return $this->hasOne(Kalab::class, 'nip', 'nip');
    }

    public function matkuls(): BelongsToMany
    {
        return $this->belongsToMany(MasterMatkul::class, 'dosen_matkul', 'nip_dosen', 'kode_matkul');
    }

    public function matkulDikoordinasi(): HasMany
    {
        return $this->hasMany(MasterMatkul::class, 'nip_koordinator', 'nip');
    }

    public function pengajuanDosens(): HasMany
    {
        return $this->hasMany(PengajuanDosen::class, 'nip_dosen', 'nip');
    }
}
