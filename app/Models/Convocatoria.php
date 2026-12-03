<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Convocatoria extends Model
{
    public const ESTADOS = [
        'preparacion' => 'En preparación',
        'votacion' => 'Votación abierta',
        'cerrada' => 'Cerrada',
    ];

    /**
     * Criterios de elegibilidad y ponderación de las Bases y Condiciones
     * de "El Polo Incuba" (septiembre 2025).
     */
    public const CRITERIOS_POR_DEFECTO = [
        ['codigo' => 'C1', 'nombre' => 'Calidad y amplitud del equipo', 'peso' => 0.30,
            'descripcion' => "Capacidad y calidad del equipo.\nHabilidades, fortalezas y debilidades del equipo.\nDedicación al proyecto, compromiso de horarios y disponibilidad."],
        ['codigo' => 'C2', 'nombre' => 'Mercado objetivo y escalabilidad', 'peso' => 0.20,
            'descripcion' => "Demanda insatisfecha.\nIdentificación clara del problema o necesidad.\nVentajas competitivas o comparativas.\nTamaño del mercado.\nPotencial de crecimiento."],
        ['codigo' => 'C3', 'nombre' => 'Implementación y escalabilidad', 'peso' => 0.20,
            'descripcion' => "Posee un Producto Mínimo Viable (MVP) desarrollado.\nPosibilidades de escalabilidad."],
        ['codigo' => 'C4', 'nombre' => 'Innovación', 'peso' => 0.15,
            'descripcion' => 'Originalidad y novedad en los productos y/o servicios.'],
        ['codigo' => 'C5', 'nombre' => 'Impacto regional', 'peso' => 0.10,
            'descripcion' => "Utilización de mano de obra pampeana.\nAporte a la solución de problemáticas regionales."],
        ['codigo' => 'C6', 'nombre' => 'Perspectiva de género e inclusión', 'peso' => 0.05,
            'descripcion' => 'Se valoran los proyectos que incorporan perspectiva de género e inclusión.'],
    ];

    protected $fillable = ['nombre', 'anio', 'descripcion', 'estado'];

    /** La convocatoria vigente: siempre la más reciente. */
    public static function actual(): ?self
    {
        return static::query()->latest('id')->first();
    }

    public function criterios(): HasMany
    {
        return $this->hasMany(Criterio::class)->orderBy('orden')->orderBy('id');
    }

    public function proyectos(): HasMany
    {
        return $this->hasMany(Proyecto::class);
    }

    public function crearCriterios(?self $copiarDe = null): void
    {
        $base = $copiarDe?->criterios()->get(['codigo', 'nombre', 'descripcion', 'peso'])->toArray()
            ?: self::CRITERIOS_POR_DEFECTO;

        foreach (array_values($base) as $i => $c) {
            $this->criterios()->create([
                'codigo' => $c['codigo'],
                'nombre' => $c['nombre'],
                'descripcion' => $c['descripcion'],
                'peso' => $c['peso'],
                'orden' => $i + 1,
            ]);
        }
    }

    public function estadoLabel(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function enPreparacion(): bool
    {
        return $this->estado === 'preparacion';
    }

    public function votacionAbierta(): bool
    {
        return $this->estado === 'votacion';
    }

    public function sumaPesos(): float
    {
        return round((float) $this->criterios->sum('peso'), 4);
    }

    public function pesosValidos(): bool
    {
        return abs($this->sumaPesos() - 1.0) < 0.0001;
    }

    /** Motivos por los que todavía no se puede abrir la votación. */
    public function problemasParaAbrir(): array
    {
        $problemas = [];
        if ($this->criterios->isEmpty()) {
            $problemas[] = 'No hay criterios cargados.';
        } elseif (! $this->pesosValidos()) {
            $problemas[] = 'Los pesos de los criterios suman '.round($this->sumaPesos() * 100, 2).' % y deben sumar 100 %.';
        }
        if ($this->proyectos()->count() === 0) {
            $problemas[] = 'No hay proyectos cargados.';
        }
        if (User::jurados()->activos()->count() === 0) {
            $problemas[] = 'No hay jurados activos.';
        }

        return $problemas;
    }
}
