<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\User;
use App\Services\Ranking;

class DashboardController extends Controller
{
    public function index()
    {
        $conv = Convocatoria::actual();
        if (! $conv) {
            return view('admin.dashboard', ['conv' => null]);
        }

        $conv->load('criterios');
        $nCriterios = $conv->criterios->count();
        $proyectoIds = $conv->proyectos()->pluck('id');
        $jurados = User::jurados()->activos()->orderBy('name')->get();

        // Proyectos completamente votados por cada jurado.
        $progreso = $jurados->map(function (User $j) use ($proyectoIds, $nCriterios) {
            $completos = $j->votos()->whereIn('proyecto_id', $proyectoIds)
                ->selectRaw('proyecto_id, count(*) as n')->groupBy('proyecto_id')
                ->get()->where('n', '>=', max($nCriterios, 1))->count();

            return ['jurado' => $j, 'completos' => $completos];
        });

        $total = $jurados->count() * $proyectoIds->count();
        $hechos = $progreso->sum('completos');

        return view('admin.dashboard', [
            'conv' => $conv,
            'nProyectos' => $proyectoIds->count(),
            'jurados' => $jurados,
            'progreso' => $progreso,
            'avance' => $total ? round($hechos / $total * 100) : 0,
            'top' => Ranking::calcular($conv)->take(3),
            'problemas' => $conv->enPreparacion() ? $conv->problemasParaAbrir() : [],
        ]);
    }
}
