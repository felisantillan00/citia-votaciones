<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Voto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConvocatoriaController extends Controller
{
    public function index()
    {
        $actual = Convocatoria::actual();
        $convocatorias = Convocatoria::withCount('proyectos')->latest('id')->get();

        return view('admin.convocatorias.index', compact('convocatorias', 'actual'));
    }

    public function create()
    {
        return view('admin.convocatorias.form', [
            'convocatoria' => new Convocatoria(['anio' => now()->year, 'nombre' => 'El Polo Incuba '.now()->year]),
            'hayAnterior' => Convocatoria::exists(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validar($request);
        $anterior = Convocatoria::actual();

        DB::transaction(function () use ($data, $request, $anterior) {
            $nueva = Convocatoria::create($data + ['estado' => 'preparacion']);
            $nueva->crearCriterios($request->boolean('copiar_criterios') ? $anterior : null);

            // Sólo se guarda la última convocatoria: las anteriores se pueden borrar al crear la nueva.
            if ($request->boolean('eliminar_anteriores')) {
                Convocatoria::where('id', '!=', $nueva->id)->get()->each->delete();
            }
        });

        return redirect()->route('admin.dashboard')->with('ok', 'Convocatoria creada. Cargá los proyectos y revisá los criterios.');
    }

    public function edit(Convocatoria $convocatoria)
    {
        return view('admin.convocatorias.form', ['convocatoria' => $convocatoria, 'hayAnterior' => false]);
    }

    public function update(Request $request, Convocatoria $convocatoria)
    {
        $convocatoria->update($this->validar($request));

        return redirect()->route('admin.convocatorias.index')->with('ok', 'Convocatoria actualizada.');
    }

    public function destroy(Convocatoria $convocatoria)
    {
        $convocatoria->delete();

        return redirect()->route('admin.convocatorias.index')->with('ok', 'Convocatoria eliminada junto con sus proyectos y votos.');
    }

    public function estado(Request $request, Convocatoria $convocatoria)
    {
        $nuevo = $request->validate(['estado' => ['required', Rule::in(array_keys(Convocatoria::ESTADOS))]])['estado'];

        if ($convocatoria->id !== Convocatoria::actual()?->id) {
            return back()->with('error', 'Sólo se puede cambiar el estado de la convocatoria vigente.');
        }

        if ($nuevo === 'votacion' && $convocatoria->enPreparacion()) {
            $convocatoria->load('criterios');
            if ($problemas = $convocatoria->problemasParaAbrir()) {
                return back()->with('error', 'No se puede abrir la votación: '.implode(' ', $problemas));
            }
        }

        if ($nuevo === 'preparacion' && Voto::whereIn('proyecto_id', $convocatoria->proyectos()->select('id'))->exists()) {
            return back()->with('error', 'Ya hay votos cargados: no se puede volver a preparación.');
        }

        $convocatoria->update(['estado' => $nuevo]);

        $msg = [
            'votacion' => 'Votación abierta: los jurados ya pueden votar.',
            'cerrada' => 'Votación cerrada. El ranking queda fijo.',
            'preparacion' => 'La convocatoria volvió a preparación.',
        ][$nuevo];

        return back()->with('ok', $msg);
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'anio' => ['required', 'integer', 'between:2020,2100'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
