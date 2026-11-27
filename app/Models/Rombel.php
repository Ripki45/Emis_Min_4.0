<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rombel extends Model
{
    protected $fillable = [
        'tingkat',
        'kode',
        'wali_guru_id',
        'wali_nama',
    ];

    public function waliGuru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_guru_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'rombel_id');
    }
}