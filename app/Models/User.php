<?php

namespace App\Models;

use App\Models\Estudiante\Estudiante;
use App\Models\Profesor\Profesor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

class User extends Authenticatable implements PasskeyUser
{
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $table = 'users';

    protected $primaryKey = 'id_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'nom_rol',
        'estado',
    ];

    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $role = trim((string) ($user->role ?: $user->nom_rol));
            $legacyRole = trim((string) $user->nom_rol);
            if ($role === '' || strtolower($role) === 'usuario') {
                $role = $legacyRole;
            }
            if ($role !== '') {
                $user->role = $role;
                $user->nom_rol = $role;
            }

            $status = trim((string) ($user->status ?: $user->estado));
            if ($status === '') {
                $status = 'Activo';
            }
            $user->status = $status;
            $user->estado = $status;
        });
    }

    public function scopeManagedAccounts(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereRaw("LOWER(TRIM(COALESCE(role, ''))) IN (?, ?)", ['profesor', 'estudiante'])
                ->orWhereRaw("LOWER(TRIM(COALESCE(nom_rol, ''))) IN (?, ?)", ['profesor', 'estudiante']);
        });
    }

    public function isManagedAccount(): bool
    {
        return in_array(strtolower(trim($this->effective_role)), ['profesor', 'estudiante'], true);
    }

    public function isActive(): bool
    {
        $status = trim((string) $this->getEffectiveStatusAttribute());

        if ($status === '' || strtolower($status) === 'activo') {
            if (strtolower($this->effective_role) === 'estudiante' && $this->estudiante && in_array($this->estudiante->estado_estudiante, ['Retirado', 'Graduado', 'Suspendido'], true)) {
                return false;
            }
            if (strtolower($this->effective_role) === 'profesor' && $this->profesor && in_array($this->profesor->estado_profesor, ['Inactivo', 'Suspendido'], true)) {
                return false;
            }
        }

        return $status === '' || strtolower($status) === 'activo';
    }

    public function getIdAttribute(): mixed
    {
        return $this->getKey();
    }

    public function getAuthIdentifierName(): string
    {
        return 'id_users';
    }

    public function passkeys(): HasMany
    {
        return $this->hasMany(Passkey::class, 'id_users', 'id_users');
    }

    public function estudiante(): HasOne
    {
        return $this->hasOne(Estudiante::class, 'id_usuario', 'id_users');
    }

    public function profesor(): HasOne
    {
        return $this->hasOne(Profesor::class, 'id_usuario', 'id_users');
    }

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'id_usuario', 'id_users');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function initials(): string
    {
        $words = explode(' ', $this->name ?? '');
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            if (! empty($word)) {
                $initials .= mb_substr($word, 0, 1);
            }
        }

        return strtoupper($initials);
    }

    public function getEffectiveRoleAttribute(): string
    {
        $legacyRole = trim((string) $this->getRawOriginal('nom_rol'));
        $currentRole = trim((string) $this->getRawOriginal('role'));

        return $legacyRole !== '' && ($currentRole === '' || strtolower($currentRole) === 'usuario')
            ? $legacyRole
            : ($currentRole !== '' ? $currentRole : $legacyRole);
    }

    public function getEffectiveStatusAttribute(): string
    {
        $status = trim((string) $this->getRawOriginal('status'));
        $legacyStatus = trim((string) $this->getRawOriginal('estado'));

        return $status !== '' ? $status : ($legacyStatus !== '' ? $legacyStatus : 'Activo');
    }
}
