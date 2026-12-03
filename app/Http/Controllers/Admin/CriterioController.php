<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ConConvocatoriaActual;
use App\Http\Controllers\Controller;
use App\Models\Criterio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CriterioController extends Controller
{
    use ConConvocatoriaActual;

    public function index()
    {
        $conv = $this->actual()->load('criterios');

        return view('admin.criterios.index', ['conv' => $conv, 'criterios' => $conv->criterios]);
    }

    public function create()
    {
        $conv = $this->editable();
        $sig = $conv->criterios()->count() + 1;

        return view('admin.criterios.form', [
            'conv' => $conv,
            'criterio' => new Criterio(['codigo' => 'C'.$sig, 'orden' => $sig]),
        ]);
    }

    public function store(Request $request)
    {
        $conv = $this->editable();
        $conv->criterios()->create($this->validar($request, $conv->id));

        return redirect()->route('admin.criterios.index')->with('ok', 'Criterio agregado.');
    }

    public function edit(Criterio $criterio)
    {
        $conv = $this->asegurarDeActual($criterio->convocatoria_id);

        return view('admin.criterios.form', compact('conv', 'criterio'));
    }

    public function update(Request $request, Criterio $criterio)
    {
        $conv = $this->asegurarDeActual($criterio->convocatoria_id);
        $data = $this->validar($request, $conv->id, $criterio->id);

        // Con la votación abierta sólo se corrigen textos: el peso y el código quedan fijos.
        if (! $conv->enPreparacion()) {
            $data = array_intersect_key($data, array_flip(['nombre', 'descripcion']));
        }

        $criterio->update($data);

        return redirect()->route('admin.criterios.index')->with('ok', 'Criterio actualizado.');
    }

    public function destroy(Criterio $criterio)
    {
        $conv = $this->asegurarDeActual($criterio->convocatoria_id);
        if (! $conv->enPreparacion()) {
            return back()->with('error', 'Los criterios no se pueden eliminar una vez abierta la votación.');
        }
        $criterio->delete();

        return redirect()->route('admin.criterios.index')->with('ok', 'Criterio eliminado.');
    }

    private function editable()
    {
        $conv = $this->actual();
        if (! $conv->enPreparacion()) {
            abort(redirect()->route('admin.criterios.index')->with('error', 'Sólo se agregan criterios con la convocatoria en preparación.'));
        }

        return $conv;
    }

    private function validar(Request $request, int $convId, ?int $ignorar = null): array
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'max:10',
                Rule::unique('criterios')->where('convocatoria_id', $convId)->ignore($ignorar)],
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'peso' => ['required', 'numeric', 'gt:0', 'max:100'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['peso' => 'ponderación', 'codigo' => 'código']);

        $data['peso'] = round($data['peso'] / 100, 4); // el formulario usa porcentaje
        $data['orden'] ??= 0;

        return $data;
    }
}
