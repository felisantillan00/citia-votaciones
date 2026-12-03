<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voto extends Model
{
    /** Escala de las bases: 1 = muy en desacuerdo ... 5 = muy de acuerdo. */
    public const ESCALA = [
        1 => ['emoji' => '😠', 'label' => 'Muy en desacuerdo'],
        2 => ['emoji' => '🙁', 'label' => 'En desacuerdo'],
        3 => ['emoji' => '😐', 'label' => 'Neutral'],
        4 => ['emoji' => '🙂', 'label' => 'De acuerdo'],
        5 => ['emoji' => '😁', 'label' => 'Muy de acuerdo'],
    ];

    protected $fillable = ['proyecto_id', 'user_id', 'criterio_id', 'puntaje'];

    protected function casts(): array
    {
        return ['puntaje' => 'integer'];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function jurado(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function criterio(): BelongsTo
    {
        return $this->belongsTo(Criterio::class);
    }
}
