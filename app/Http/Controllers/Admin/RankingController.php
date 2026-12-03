<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ConConvocatoriaActual;
use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Ranking;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RankingController extends Controller
{
    use ConConvocatoriaActual;

    public function index(Request $request)
    {
        $conv = $this->actual();
        $categoria = $request->validate([
            'categoria' => ['nullable', Rule::in(array_keys(Proyecto::CATEGORIAS))],
        ])['categoria'] ?? null;

        return view('admin.ranking', [
            'conv' => $conv,
            'categoria' => $categoria,
            'criterios' => $conv->criterios()->get(),
            'filas' => Ranking::calcular($conv, $categoria),
            'nJurados' => User::jurados()->activos()->count(),
        ]);
    }

    public function exportar()
    {
        $conv = $this->actual();
        $criterios = $conv->criterios()->get();
        $filas = Ranking::calcular($conv);
        $nombre = 'ranking-'.str($conv->nombre)->slug().'.csv';

        return response()->streamDownload(function () use ($criterios, $filas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel respete los acentos
            fputcsv($out, array_merge(
                ['Posición', 'Proyecto', 'Responsable', 'Categoría', 'Modalidad'],
                $criterios->map(fn ($c) => $c->codigo.' ('.$c->porcentaje().')')->all(),
                ['Puntaje final (1-5)', 'Porcentaje', 'Jurados que completaron', 'Seleccionado']
            ), ';');
            foreach ($filas as $f) {
                $p = $f['proyecto'];
                fputcsv($out, array_merge(
                    [$f['posicion'], $p->titulo, $p->responsable, $p->categoriaLabel(), $p->modalidadLabel()],
                    $criterios->map(fn ($c) => Ranking::formato($f['promedios'][$c->id], 2))->all(),
                    [Ranking::formato($f['puntaje'], 3), Ranking::formato($f['porcentaje'], 1).' %',
                        $f['jurados_completos'], $p->seleccionado ? 'Sí' : 'No']
                ), ';');
            }
            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function seleccion(Proyecto $proyecto)
    {
        $this->asegurarDeActual($proyecto->convocatoria_id);
        $proyecto->update(['seleccionado' => ! $proyecto->seleccionado]);

        return back()->with('ok', $proyecto->seleccionado
            ? "«{$proyecto->titulo}» marcado como seleccionado para incubar."
            : "«{$proyecto->titulo}» ya no está marcado como seleccionado.");
    }
}
