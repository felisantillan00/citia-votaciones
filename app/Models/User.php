<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROL_ADMIN = 'admin';
    public const ROL_JURADO = 'jurado';

    /** Instituciones que integran el jurado según las bases. */
    public const INSTITUCIONES = [
        'Consejo de Administración de CITIA',
        'Gerencia del Centro de Incubación',
        'INTA',
        'INTI',
        'UNLPam',
        'UNILPA',
        'Asesor / invitado externo',
    ];

    protected $fillable = ['name', 'email', 'password', 'rol', 'institucion', 'activo'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['rol' => self::ROL_JURADO, 'activo' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function esAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }

    public function esJurado(): bool
    {
        return $this->rol === self::ROL_JURADO;
    }

    public function votos(): HasMany
    {
        return $this->hasMany(Voto::class);
    }

    public function scopeJurados(Builder $q): Builder
    {
        return $q->where('rol', self::ROL_JURADO);
    }

    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('activo', true);
    }
}
