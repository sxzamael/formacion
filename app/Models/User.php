<?php

namespace App\Models;

use App\Enums\RolUsuario;
use App\Models\Concerns\RegistraBitacora;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int|null $coordinacion_zona_id
 * @property int|null $figura_id
 * @property bool $activo
 * @property-read RolUsuario|null $rol
 * @property-read Figura|null $figura
 * @property-read CoordinacionZona|null $zona
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'coordinacion_zona_id', 'figura_id', 'activo'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, RegistraBitacora, TwoFactorAuthenticatable;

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
            'activo' => 'boolean',
            'coordinacion_zona_id' => 'integer',
            'figura_id' => 'integer',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /** Entra al panel quien tiene acceso activo y un rol; registrarse en el sitio no basta. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->activo && $this->rol !== null;
    }

    /** Rol de seguimiento, tomado de los roles de Shield. El super_admin tiene el alcance de la Dirección. */
    public function getRolAttribute(): ?RolUsuario
    {
        return match (true) {
            $this->hasRole([RolUsuario::Direccion->value, self::superAdmin()]) => RolUsuario::Direccion,
            $this->hasRole(RolUsuario::Coordinador->value) => RolUsuario::Coordinador,
            $this->hasRole(RolUsuario::Formador->value) => RolUsuario::Formador,
            default => null,
        };
    }

    /** Cambia el rol de seguimiento sin tocar otros roles que tenga en Shield. */
    public function asignarRol(RolUsuario $rol): static
    {
        $anterior = $this->rol;
        if ($anterior !== $rol) {
            Bitacora::registrar('permiso', "Usuario «{$this->name}»", $this, ['rol' => [$anterior?->value, $rol->value]]);
        }
        foreach (RolUsuario::cases() as $otro) {
            if ($otro !== $rol && $this->hasRole($otro->value)) {
                $this->removeRole($otro->value);
            }
        }

        return $this->assignRole($rol->value);
    }

    public static function superAdmin(): string
    {
        return (string) config('filament-shield.super_admin.name', 'super_admin');
    }

    public function esDireccion(): bool
    {
        return $this->rol === RolUsuario::Direccion;
    }

    public function esCoordinador(): bool
    {
        return $this->rol === RolUsuario::Coordinador;
    }

    public function esFormador(): bool
    {
        return $this->rol === RolUsuario::Formador;
    }

    /** @return BelongsTo<CoordinacionZona, $this> */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(CoordinacionZona::class, 'coordinacion_zona_id');
    }

    /** @return BelongsTo<Figura, $this> */
    public function figura(): BelongsTo
    {
        return $this->belongsTo(Figura::class)->withoutGlobalScopes();
    }

    /** @return HasMany<Evento, $this> */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'formador_id');
    }

    /**
     * Usuarios que pueden impartir, limitados a la zona de quien consulta.
     *
     * @return array<int, string>
     */
    public static function opcionesFormador(?int $zona = null): array
    {
        $yo = auth()->user();
        $zona = $yo && ! $yo->esDireccion() ? $yo->coordinacion_zona_id : $zona;
        $con = fn (array $roles) => fn (Builder $q) => $q->whereIn('name', $roles);
        $direccion = [RolUsuario::Direccion->value, self::superAdmin()];

        return static::query()->where('activo', true)->whereHas('roles', $con([RolUsuario::Formador->value, ...$direccion]))
            ->when($zona, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('coordinacion_zona_id', $zona)->orWhereHas('roles', $con($direccion))))
            ->orderBy('name')->pluck('name', 'id')->all();
    }
}
