<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan Composite PK (`id_area`, `nomor_lemari`):
 * Untuk update/delete spesifik pada composite PK, gunakan DB::table('lemari')->where(...).
 */
class Lemari extends Model
{
    protected $table = 'lemari';
    protected $primaryKey = 'nomor_lemari';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['id_area', 'nomor_lemari', 'nama_lemari'];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'id_area', 'id_area');
    }
}
