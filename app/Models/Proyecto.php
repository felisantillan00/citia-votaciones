<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proyecto extends Model
{
    public const CATEGORIAS = [
        'desarrollo_inicial' => 'Desarrollo Inicial',
        'crecimiento' => 'Crecimiento',
    ];

    public const MODALIDADES = [
        'virtual' => 'Incubación virtual',
        'presencial' => 'Incubación presencial',
    ];

    /** Actividades de la Economía del Conocimiento listadas en las bases. */
    public const ACTIVIDADES = [
        'Diseño y desarrollo de software',
        'Diseño y desarrollo de hardware',
        'Redes de comunicación',
        'Telecomunicaciones',
        'Biotecnología',
        'Servicios basados en el conocimiento',
        'Industrias creativas',
        'Química',
        'Geoingeniería',
        'Neurotecnología',
        'Nanotecnología y nanociencia',
        'Producción de bienes 4.0',
        'Agrotecnología',
        'Tecnología aplicada a la salud',
        'Biomedicina',
        'Tecnología médica',
        'Energías renovables',
        'Sostenibilidad ambiental',
    ];

    protected $fillable = [
        'convocatoria_id', 'titulo', 'responsable', 'email', 'categoria', 'modalidad',
        'cuit', 'actividades', 'descripcion', 'video_url', 'seleccionado',
    ];

    protected function casts(): array
    {
        return [
            'actividades' => 'array',
            'seleccionado' => 'boolean',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class);
    }

    public function votos(): HasMany
    {
        return $this->hasMany(Voto::class);
    }

    public function categoriaLabel(): string
    {
        return self::CATEGORIAS[$this->categoria] ?? $this->categoria;
    }

    public function modalidadLabel(): string
    {
        return self::MODALIDADES[$this->modalidad] ?? $this->modalidad;
    }
}
