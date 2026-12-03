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

    protected $fillable = ['name', 'email', 'password', 'rol', 'institucion', 'telefono', 'activo'];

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

    /**
     * Número en formato internacional para wa.me (Argentina por defecto).
     * "02302 15-412345" o "2302 412345" -> "5492302412345".
     */
    public function whatsapp(): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $this->telefono);
        if ($n === '') {
            return null;
        }
        if (str_starts_with($n, '54')) {
            return $n;
        }
        $n = ltrim($n, '0');
        // Quita el "15" de los celulares escritos como "área 15 número".
        // Un número argentino tiene 10 dígitos; con el 15 agregado quedan 12.
        if (strlen($n) === 12) {
            $n = preg_replace('/^(\d{2,4})15(\d{6,8})$/', '$1$2', $n);
        }

        return '549'.$n;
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
