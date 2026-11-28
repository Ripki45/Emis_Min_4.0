<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PmbRegistrationType extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'emis_mapping',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(PmbRegistration::class, 'pmb_registration_type_id');
    }
}