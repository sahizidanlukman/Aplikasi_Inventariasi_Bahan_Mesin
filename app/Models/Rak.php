<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan Composite PK (`id_area`, `nomor_lemari`, `nomor_rak`):
 * Untuk update/delete spesifik pada composite PK, gunakan DB::table('rak')->where(...).
 */
class Rak extends Model
{
    protected $table = 'rak';
    protected $primaryKey = 'nomor_rak';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['id_area', 'nomor_lemari', 'nomor_rak', 'kapasitas'];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'id_area', 'id_area');
    }
}
