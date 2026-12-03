<?php

namespace App\Http\Controllers\Jurado;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Proyecto;
use App\Models\Voto;
use App\Services\Ranking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VotacionController extends Controller
{
    public function index(Request $request)
    {
        $conv = Convocatoria::actual();
        if (! $conv || $conv->enPreparacion()) {
            return view('jurado.index', ['conv' => $conv, 'proyectos' => collect()]);
        }

        $nCriterios = $conv->criterios()->count();
        $misVotos = Voto::where('user_id', $request->user()->id)
            ->whereIn('proyecto_id', $conv->proyectos()->select('id'))
            ->selectRaw('proyecto_id, count(*) as n')->groupBy('proyecto_id')
            ->pluck('n', 'proyecto_id');

        $proyectos = $conv->proyectos()->orderBy('categoria')->orderBy('titulo')->get()
            ->each(function (Proyecto $p) use ($misVotos, $nCriterios) {
                $n = (int) ($misVotos[$p->id] ?? 0);
                $p->estado_voto = $n === 0 ? 'pendiente' : ($n >= $nCriterios ? 'votado' : 'parcial');
            });

        return view('jurado.index', compact('conv', 'proyectos'));
    }

    public function show(Request $request, Proyecto $proyecto)
    {
        $conv = $this->convocatoriaDe($proyecto);
        $criterios = $conv->criterios()->get();
        $proyecto->load(['votos' => fn ($q) => $q->where('user_id', $request->user()->id)]);
        $misVotos = $proyecto->votos->pluck('puntaje', 'criterio_id');

        $ids = $conv->proyectos()->orderBy('categoria')->orderBy('titulo')->pluck('id')->values();
        $pos = $ids->search($proyecto->id);

        return view('jurado.proyecto', [
            'conv' => $conv,
            'proyecto' => $proyecto,
            'criterios' => $criterios,
            'misVotos' => $misVotos,
            'miPuntaje' => Ranking::puntajeDeJurado($proyecto, $request->user(), $criterios),
            'anterior' => $pos > 0 ? $ids[$pos - 1] : null,
            'siguiente' => $ids[$pos + 1] ?? null,
            'posicion' => $pos + 1,
            'total' => $ids->count(),
        ]);
    }

    public function store(Request $request, Proyecto $proyecto)
    {
        $conv = $this->convocatoriaDe($proyecto);
        if (! $conv->votacionAbierta()) {
            return back()->with('error', 'La votación está cerrada: ya no se pueden modificar los votos.');
        }

        $criterios = $conv->criterios()->get();
        $reglas = [];
        $nombres = [];
        foreach ($criterios as $c) {
            $reglas["puntajes.{$c->id}"] = ['required', 'integer', 'between:1,5'];
            $nombres["puntajes.{$c->id}"] = $c->codigo.' · '.$c->nombre;
        }
        $data = $request->validate($reglas, [
            'puntajes.*.required' => 'Falta puntuar :attribute.',
        ], $nombres);

        DB::transaction(function () use ($data, $criterios, $proyecto, $request) {
            foreach ($criterios as $c) {
                Voto::updateOrCreate(
                    ['proyecto_id' => $proyecto->id, 'user_id' => $request->user()->id, 'criterio_id' => $c->id],
                    ['puntaje' => (int) $data['puntajes'][$c->id]]
                );
            }
        });

        // Lleva al siguiente proyecto que el jurado todavía no completó.
        $nCriterios = $criterios->count();
        $siguiente = $conv->proyectos()->orderBy('categoria')->orderBy('titulo')
            ->withCount(['votos as mios' => fn ($q) => $q->where('user_id', $request->user()->id)])
            ->get()->first(fn ($p) => $p->mios < $nCriterios);

        $msg = "Voto guardado para «{$proyecto->titulo}».";

        return $siguiente
            ? redirect()->route('jurado.proyecto', $siguiente)->with('ok', $msg.' Seguimos con el próximo.')
            : redirect()->route('jurado.index')->with('ok', $msg.' ¡Votaste todos los proyectos!');
    }

    private function convocatoriaDe(Proyecto $proyecto): Convocatoria
    {
        $conv = Convocatoria::actual();
        abort_unless($conv && $conv->id === $proyecto->convocatoria_id && ! $conv->enPreparacion(), 404);

        return $conv;
    }
}
