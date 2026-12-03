<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Criterio extends Model
{
    protected $fillable = ['convocatoria_id', 'codigo', 'nombre', 'descripcion', 'peso', 'orden'];

    protected function casts(): array
    {
        return ['peso' => 'float'];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class);
    }

    public function votos(): HasMany
    {
        return $this->hasMany(Voto::class);
    }

    /** Ítems de la descripción, uno por línea. */
    public function items(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $this->descripcion))));
    }

    public function porcentaje(): string
    {
        return rtrim(rtrim(number_format($this->peso * 100, 2, ',', ''), '0'), ',').' %';
    }
}
