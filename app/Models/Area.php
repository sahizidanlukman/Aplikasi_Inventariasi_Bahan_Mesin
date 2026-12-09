<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $table = 'area';
    protected $primaryKey = 'id_area';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['id_area', 'nama_area'];

    public function lemaris(): HasMany
    {
        return $this->hasMany(Lemari::class, 'id_area', 'id_area');
    }
}
