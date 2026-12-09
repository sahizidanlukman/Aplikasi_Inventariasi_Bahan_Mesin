<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    protected $table = 'jabatan';
    protected $primaryKey = 'id_jabatan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['id_jabatan', 'nama_jabatan'];

    public function dosens(): HasMany
    {
        return $this->hasMany(Dosen::class, 'id_jabatan', 'id_jabatan');
    }
}
