<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

/**
 * Usuario del sistema (cada integrante del equipo).
 * Implementa JWTSubject para poder emitir tokens JWT.
 */
class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', // se guarda con bcrypt automáticamente
        ];
    }

    public function perfil(): HasOne
    {
        return $this->hasOne(Perfil::class);
    }

    /** Identificador que se guarda en el claim "sub" del token. */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /** Claims adicionales que viajan dentro del token. */
    public function getJWTCustomClaims(): array
    {
        return ['perfil_id' => $this->perfil?->id];
    }
}
