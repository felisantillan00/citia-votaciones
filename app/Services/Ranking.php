<?php

namespace App\Services;

use App\Models\Convocatoria;
use App\Models\Proyecto;
use App\Models\User;
use App\Models\Voto;
use Illuminate\Support\Collection;

/**
 * Cálculo del puntaje según las Bases:
 *
 *  1. Para cada criterio Cn se promedian los puntajes (1 a 5) de todos los
 *     jurados que lo votaron: promedio_Cn = Σ puntajes / cantidad de jurados.
 *     Ese promedio nunca supera 5.
 *  2. El puntaje final es la suma ponderada: Σ promedio_Cn × peso_Cn.
 *     Con pesos que suman 100 % el resultado también queda entre 1 y 5.
 */
class Ranking
{
    /**
     * @return Collection<int, array{
     *   proyecto: Proyecto, promedios: array<int, float|null>, puntaje: float,
     *   porcentaje: float, jurados_completos: int, jurados_con_votos: int,
     *   completo: bool, posicion: int}>
     */
    public static function calcular(Convocatoria $convocatoria, ?string $categoria = null): Collection
    {
        $criterios = $convocatoria->criterios()->get();
        $proyectos = $convocatoria->proyectos()
            ->when($categoria, fn ($q) => $q->where('categoria', $categoria))
            ->with('votos')
            ->get();

        $filas = $proyectos->map(function (Proyecto $p) use ($criterios) {
            $promedios = [];
            $puntaje = 0.0;
            foreach ($criterios as $c) {
                $votosC = $p->votos->where('criterio_id', $c->id);
                $prom = $votosC->isEmpty() ? null : $votosC->avg('puntaje');
                $promedios[$c->id] = $prom === null ? null : round($prom, 4);
                $puntaje += ($prom ?? 0) * $c->peso;
            }

            $porJurado = $p->votos->groupBy('user_id');
            $completos = $porJurado->filter(
                fn ($vs) => $vs->pluck('criterio_id')->unique()->count() >= $criterios->count()
            )->count();

            return [
                'proyecto' => $p,
                'promedios' => $promedios,
                'puntaje' => round($puntaje, 3),
                'porcentaje' => round($puntaje / 5 * 100, 1),
                'jurados_completos' => $completos,
                'jurados_con_votos' => $porJurado->count(),
                'completo' => ! in_array(null, $promedios, true) && $criterios->isNotEmpty(),
            ];
        });

        // Orden: puntaje final; desempate por los criterios de mayor peso.
        $orden = $criterios->sortByDesc('peso')->pluck('id')->all();
        $filas = $filas->sort(function ($a, $b) use ($orden) {
            if ($a['puntaje'] !== $b['puntaje']) {
                return $b['puntaje'] <=> $a['puntaje'];
            }
            foreach ($orden as $id) {
                $cmp = ($b['promedios'][$id] ?? 0) <=> ($a['promedios'][$id] ?? 0);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return strcmp($a['proyecto']->titulo, $b['proyecto']->titulo);
        })->values();

        return $filas->map(fn ($f, $i) => $f + ['posicion' => $i + 1]);
    }

    /** Puntaje ponderado que le dio un jurado puntual a un proyecto (o null si no completó). */
    public static function puntajeDeJurado(Proyecto $proyecto, User $jurado, Collection $criterios): ?float
    {
        $votos = $proyecto->votos->where('user_id', $jurado->id)->keyBy('criterio_id');
        if ($criterios->isEmpty() || $criterios->contains(fn ($c) => ! $votos->has($c->id))) {
            return null;
        }

        return round($criterios->sum(fn ($c) => $votos[$c->id]->puntaje * $c->peso), 3);
    }

    public static function formato(float|null $n, int $dec = 2): string
    {
        return $n === null ? '—' : number_format($n, $dec, ',', '.');
    }
}
