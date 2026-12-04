<?php

namespace App\Http\Controllers;

use App\Models\Convocatoria;
use App\Models\Proyecto;
use App\Services\Ranking;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pantalla de resultados finales (podio + tabla), pensada para proyectar en la
 * conferencia. La ven el admin siempre, y los jurados y el público sólo cuando
 * el admin publica los resultados.
 */
class ResultadosController extends Controller
{
    public function admin(Request $request)
    {
        $conv = Convocatoria::actual();
        if (! $conv) {
            return redirect()->route('admin.convocatorias.create')->with('error', 'Primero creá una convocatoria.');
        }

        return $this->mostrar($request, $conv, 'admin');
    }

    public function jurado(Request $request)
    {
        $conv = Convocatoria::actual();
        abort_unless($conv, 404);

        return $this->mostrar($request, $conv, 'jurado');
    }

    public function publico(Request $request, string $token)
    {
        $conv = Convocatoria::where('token_publico', $token)->firstOrFail();

        return $this->mostrar($request, $conv, 'publico');
    }

    public function publicar(Request $request)
    {
        $conv = Convocatoria::actual();
        abort_unless($conv, 404);

        if ($conv->resultados_publicados) {
            $conv->update(['resultados_publicados' => false]);

            return back()->with('ok', 'Resultados despublicados: el link público y la vista de jurados dejaron de funcionar.');
        }

        if ($conv->estado !== 'cerrada') {
            return back()->with('error', 'Cerrá la votación antes de publicar los resultados.');
        }

        $conv->asegurarToken();
        $conv->update(['resultados_publicados' => true]);

        return back()->with('ok', 'Resultados publicados. Ya podés compartir el link.');
    }

    private function mostrar(Request $request, Convocatoria $conv, string $modo)
    {
        $categoria = $request->validate([
            'categoria' => ['nullable', Rule::in(array_keys(Proyecto::CATEGORIAS))],
        ])['categoria'] ?? null;

        $cerrada = $conv->estado === 'cerrada';
        $previa = $modo === 'admin' && $request->boolean('previa');

        // Mientras se vota (o hasta que el admin publique) se muestra una pantalla de espera.
        $visible = $modo === 'admin' ? ($cerrada || $previa) : ($cerrada && $conv->resultados_publicados);
        if (! $visible) {
            return view('resultados-espera', [
                'conv' => $conv,
                'modo' => $modo,
                'avance' => $conv->avanceVotacion(),
                'cerrada' => $cerrada,
            ]);
        }

        $filas = Ranking::calcular($conv, $categoria);

        return view('resultados', [
            'conv' => $conv,
            'modo' => $modo,
            'categoria' => $categoria,
            'previa' => ! $cerrada,
            'podio' => $filas->take(3),
            'resto' => $filas->slice(3)->values(),
            'linkPublico' => $conv->token_publico ? route('resultados.publico', $conv->token_publico) : null,
        ]);
    }
}
