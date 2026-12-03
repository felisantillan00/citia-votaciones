<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class JuradoController extends Controller
{
    public function index()
    {
        $conv = Convocatoria::actual();
        $proyectoIds = $conv?->proyectos()->pluck('id') ?? collect();

        $jurados = User::jurados()->orderByDesc('activo')->orderBy('name')
            ->withCount(['votos as proyectos_votados' => fn ($q) => $q
                ->whereIn('proyecto_id', $proyectoIds)
                ->select(\DB::raw('count(distinct proyecto_id)'))])
            ->get();

        return view('admin.jurados.index', [
            'jurados' => $jurados,
            'nProyectos' => $proyectoIds->count(),
        ]);
    }

    public function create()
    {
        return view('admin.jurados.form', ['jurado' => new User(['activo' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validar($request);
        User::create($data + ['rol' => User::ROL_JURADO]);

        return redirect()->route('admin.jurados.index')->with('ok', 'Jurado creado. Pasale su correo y contraseña para que ingrese.');
    }

    public function edit(User $jurado)
    {
        $this->asegurarJurado($jurado);

        return view('admin.jurados.form', compact('jurado'));
    }

    public function update(Request $request, User $jurado)
    {
        $this->asegurarJurado($jurado);
        $data = $this->validar($request, $jurado);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $jurado->update($data);

        return redirect()->route('admin.jurados.index')->with('ok', 'Jurado actualizado.');
    }

    public function destroy(User $jurado)
    {
        $this->asegurarJurado($jurado);
        $jurado->delete();

        return redirect()->route('admin.jurados.index')->with('ok', 'Jurado eliminado junto con sus votos.');
    }

    private function asegurarJurado(User $u): void
    {
        abort_unless($u->esJurado(), 404);
    }

    private function validar(Request $request, ?User $jurado = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($jurado?->id)],
            'institucion' => ['nullable', 'string', 'max:255'],
            'password' => [$jurado ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], [], ['name' => 'nombre', 'institucion' => 'institución']);
        $data['activo'] = $request->boolean('activo');

        return $data;
    }
}
