<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RdmScore extends Model
{
    public const SUBJECTS_MI = [
        "Al-Qur'an Hadis",
        'Akidah Akhlak',
        'Fikih',
        'Sejarah Kebudayaan Islam (SKI)',
        'Pendidikan Pancasila',
        'Bahasa Indonesia',
        'Bahasa Arab',
        'Matematika',
        'IPAS (Ilmu Pengetahuan Alam dan Sosial)',
        'Bahasa Inggris',
        'Seni Budaya (SBdP)',
        'PJOK',
        'Muatan Lokal (Bahasa Sunda / BTQ)',
    ];

    public const SEMESTERS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];

    protected $fillable = [
        'student_id',
        'subject',
        'semester',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'score' => 'float',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}