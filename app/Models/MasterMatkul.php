<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterMatkul extends Model
{
    protected $table = 'master_matkul';
    protected $primaryKey = 'kode';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['kode', 'nama', 'prodi', 'semester', 'lab', 'jobsheet', 'nip_koordinator'];

    public function koordinator(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'nip_koordinator', 'nip');
    }

    public function dosens(): BelongsToMany
    {
        return $this->belongsToMany(Dosen::class, 'dosen_matkul', 'kode_matkul', 'nip_dosen');
    }

    public function pengajuanDosens(): HasMany
    {
        return $this->hasMany(PengajuanDosen::class, 'kode_matkul', 'kode');
    }
}
