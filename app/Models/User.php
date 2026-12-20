<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    public const ROLE_EMPLOYEE = 1;

    public const ROLE_SUPERVISOR = 3;

    public const ROLE_MANAGER = 4;

    public const ROLE_DEVELOPER = 8;

    public const ROLES = [
        self::ROLE_EMPLOYEE,
        self::ROLE_SUPERVISOR,
        self::ROLE_MANAGER,
        self::ROLE_DEVELOPER,
    ];

    use HasApiTokens, SoftDeletes;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'company_name',
        'db_code',
        'nip',
        'role',
        'language',
        'outsource',
        'must_change_password',
        'is_active',
        'provisioning_operation_id',
        'deletion_operation_id',
        'purge_after_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'nip' => 'integer',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'purge_after_at' => 'datetime',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function isDeveloper(): bool
    {
        return (int) $this->role >= 8;
    }
}
