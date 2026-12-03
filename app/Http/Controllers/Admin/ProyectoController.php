<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ConConvocatoriaActual;
use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Ranking;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProyectoController extends Controller
{
    use ConConvocatoriaActual;

    public function index(Request $request)
    {
        $conv = $this->actual();
        $proyectos = $conv->proyectos()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('titulo', 'like', '%'.$request->q.'%')
                ->orWhere('responsable', 'like', '%'.$request->q.'%')))
            ->when($request->filled('categoria'), fn ($q) => $q->where('categoria', $request->categoria))
            ->withCount(['votos as jurados_count' => fn ($q) => $q->select(\DB::raw('count(distinct user_id)'))])
            ->orderBy('titulo')
            ->get();

        return view('admin.proyectos.index', compact('conv', 'proyectos'));
    }

    public function show(Proyecto $proyecto)
    {
        $conv = $this->asegurarDeActual($proyecto->convocatoria_id);
        $criterios = $conv->criterios()->get();
        $proyecto->load('votos');
        $fila = Ranking::calcular($conv)->firstWhere('proyecto.id', $proyecto->id);
        $jurados = User::jurados()->orderBy('name')->get()
            ->filter(fn ($j) => $j->activo || $proyecto->votos->contains('user_id', $j->id));

        return view('admin.proyectos.show', compact('conv', 'proyecto', 'criterios', 'fila', 'jurados'));
    }

    public function create()
    {
        return view('admin.proyectos.form', ['conv' => $this->actual(), 'proyecto' => new Proyecto(['actividades' => []])]);
    }

    public function store(Request $request)
    {
        $conv = $this->actual();
        $conv->proyectos()->create($this->validar($request));

        return redirect()->route('admin.proyectos.index')->with('ok', 'Proyecto agregado.');
    }

    public function edit(Proyecto $proyecto)
    {
        $conv = $this->asegurarDeActual($proyecto->convocatoria_id);

        return view('admin.proyectos.form', compact('conv', 'proyecto'));
    }

    public function update(Request $request, Proyecto $proyecto)
    {
        $this->asegurarDeActual($proyecto->convocatoria_id);
        $proyecto->update($this->validar($request));

        return redirect()->route('admin.proyectos.show', $proyecto)->with('ok', 'Proyecto actualizado.');
    }

    public function destroy(Proyecto $proyecto)
    {
        $this->asegurarDeActual($proyecto->convocatoria_id);
        $proyecto->delete();

        return redirect()->route('admin.proyectos.index')->with('ok', 'Proyecto eliminado junto con sus votos.');
    }

    private function validar(Request $request): array
    {
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'responsable' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'categoria' => ['required', Rule::in(array_keys(Proyecto::CATEGORIAS))],
            'modalidad' => ['required', Rule::in(array_keys(Proyecto::MODALIDADES))],
            'cuit' => ['nullable', 'string', 'max:20'],
            'actividades' => ['nullable', 'array'],
            'actividades.*' => [Rule::in(Proyecto::ACTIVIDADES)],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'video_url' => ['nullable', 'url', 'max:255'],
        ], [], ['titulo' => 'título', 'video_url' => 'video pitch']);

        $data['actividades'] = $data['actividades'] ?? [];

        return $data;
    }
}
