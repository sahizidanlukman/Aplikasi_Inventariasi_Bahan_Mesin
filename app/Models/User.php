<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'user';
    protected $primaryKey = 'id_user';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'username',
        'password_hash',
        'nama',
        'email',
        'role',
    ];

    protected $hidden = [
        'password_hash',
    ];

    /**
     * Override kolom password agar Auth::attempt() memakai `password_hash` sesuai PDM.
     */
    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class, 'id_user', 'id_user');
    }

    public function plp(): HasOne
    {
        return $this->hasOne(Plp::class, 'id_user', 'id_user');
    }

    public function teknisi(): HasOne
    {
        return $this->hasOne(Teknisi::class, 'id_user', 'id_user');
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class, 'id_user', 'id_user');
    }

    /**
     * Normalisasi key jabatan dosen: 'biasa' | 'kalab' | 'kajur' | 'koor' | ''
     */
    public function jabatanKey(): string
    {
        if ($this->role !== 'dosen') {
            return '';
        }

        $dosen = $this->dosen;
        if (! $dosen) {
            return 'biasa';
        }

        if ($dosen->id_jabatan === 'JAB-02') {
            return 'kalab';
        }

        if ($dosen->id_jabatan === 'JAB-03') {
            return 'kajur';
        }

        if ($dosen->id_jabatan === 'JAB-04') {
            return 'koor';
        }

        return 'biasa';
    }

    public function isKalab(): bool
    {
        return $this->jabatanKey() === 'kalab';
    }

    public function isKajur(): bool
    {
        return $this->jabatanKey() === 'kajur';
    }

    public function isKoor(): bool
    {
        return $this->jabatanKey() === 'koor';
    }
}
