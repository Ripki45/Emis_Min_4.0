<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterSchool extends Model
{
    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'jenjang',
        'alamat',
        'desa',
        'kecamatan',
        'kepala_sekolah',
        'no_hp',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'master_school_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(PmbRegistration::class, 'master_school_id');
    }
}