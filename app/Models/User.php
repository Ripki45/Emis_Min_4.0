<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
// use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    // use TwoFactorAuthenticatable;

    public const ROLE_SUPERADMIN = 'superadmin';
    public const ROLE_ADMIN_SEKOLAH = 'admin_sekolah';
    public const ROLE_ORANG_TUA = 'orang_tua';

    public const ROLES = [
        self::ROLE_SUPERADMIN => 'Superadmin',
        self::ROLE_ADMIN_SEKOLAH => 'Admin Sekolah',
        self::ROLE_ORANG_TUA => 'Orang Tua / Wali',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'role',
        'master_school_id',
        'is_active',
        'email_verified_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function masterSchool(): BelongsTo
    {
        return $this->belongsTo(MasterSchool::class, 'master_school_id');
    }

    public function pmbRegistration(): HasOne
    {
        return $this->hasOne(PmbRegistration::class, 'parent_user_id');
    }

    public function isSuperadmin(): bool
    {
        return ($this->role ?? self::ROLE_SUPERADMIN) === self::ROLE_SUPERADMIN;
    }

    public function isAdminSekolah(): bool
    {
        return $this->role === self::ROLE_ADMIN_SEKOLAH;
    }

    public function isOrangTua(): bool
    {
        return $this->role === self::ROLE_ORANG_TUA;
    }
}