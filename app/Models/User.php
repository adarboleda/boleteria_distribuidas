<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

#[Fillable(['name', 'email', 'password', 'rol'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // Identificador que va en el claim "sub" del token JWT.
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    // Datos extra dentro del token. El rol va en el token para que la API no tenga que consultarlo.
    public function getJWTCustomClaims(): array
    {
        return ['name' => $this->name, 'rol' => $this->rol];
    }

    // Los administradores crean eventos. Los clientes solo compran.
    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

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
        ];
    }
}
