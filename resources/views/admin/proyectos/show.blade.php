@use('App\Services\Ranking')
<x-layout :title="$proyecto->titulo">
    <a href="{{ route('admin.proyectos.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-primario"><x-icon name="chevron-left" class="size-4" />Proyectos</a>
    <x-page-header :title="$proyecto->titulo" :subtitle="$proyecto->responsable.($proyecto->email ? ' · '.$proyecto->email : '')">
        <x-slot:actions>
            <a href="{{ route('admin.proyectos.edit', $proyecto) }}" class="btn btn-borde"><x-icon name="edit" class="size-4" />Editar</a>
            <form method="POST" action="{{ route('admin.proyectos.destroy', $proyecto) }}" onsubmit="return confirm('¿Eliminar este proyecto y todos sus votos?')">
                @csrf @method('DELETE')
                <button class="btn btn-peligro"><x-icon name="trash" class="size-4" />Eliminar</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="space-y-6">
            <section class="card p-5">
                <div class="mb-3 flex flex-wrap gap-1.5">
                    <span class="badge bg-primario-50 text-primario">{{ $proyecto->categoriaLabel() }}</span>
                    <span class="badge bg-slate-100 text-slate-600">{{ $proyecto->modalidadLabel() }}</span>
                    @if ($proyecto->cuit)<span class="badge bg-slate-100 text-slate-600">CUIT {{ $proyecto->cuit }}</span>@endif
                </div>
                @if ($proyecto->descripcion)
                    <p class="text-sm whitespace-pre-line text-slate-700">{{ $proyecto->descripcion }}</p>
                @else
                    <p class="text-sm text-slate-400">Sin resumen.</p>
                @endif
                @if ($proyecto->actividades)
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($proyecto->actividades as $a)<span class="badge bg-white text-slate-600 ring-1 ring-slate-200">{{ $a }}</span>@endforeach
                    </div>
                @endif
                @if ($proyecto->video_url)
                    <a href="{{ $proyecto->video_url }}" target="_blank" rel="noopener" class="btn btn-borde mt-4"><x-icon name="video" class="size-4" />Ver video pitch</a>
                @endif
            </section>

            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-5 py-3 font-semibold">Votos por jurado</h2>
                <div class="overflow-x-auto">
                    <table class="tabla min-w-[36rem]">
                        <thead><tr>
                            <th>Jurado</th>
                            @foreach ($criterios as $c)<th class="text-center" title="{{ $c->nombre }}">{{ $c->codigo }}</th>@endforeach
                            <th class="text-right">Ponderado</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($jurados as $j)
                            @php $vs = $proyecto->votos->where('user_id', $j->id)->keyBy('criterio_id'); @endphp
                            <tr>
                                <td class="font-medium">{{ $j->name }}</td>
                                @foreach ($criterios as $c)<td class="text-center">{{ $vs[$c->id]->puntaje ?? '—' }}</td>@endforeach
                                <td class="text-right font-semibold">{{ Ranking::formato(Ranking::puntajeDeJurado($proyecto, $j, $criterios), 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr class="bg-primario-50 font-semibold">
                            <td class="px-3 py-3">Promedio</td>
                            @foreach ($criterios as $c)<td class="px-3 py-3 text-center">{{ Ranking::formato($fila['promedios'][$c->id] ?? null) }}</td>@endforeach
                            <td class="px-3 py-3 text-right text-primario">{{ Ranking::formato($fila['puntaje'] ?? null, 3) }}</td>
                        </tr></tfoot>
                    </table>
                </div>
            </section>
        </div>

        <aside class="space-y-4">
            <div class="card p-5 text-center">
                <div class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Puntaje final</div>
                <div class="mt-1 text-5xl font-extrabold text-primario">{{ Ranking::formato($fila['puntaje'] ?? 0) }}</div>
                <div class="text-sm text-slate-500">de 5 · {{ Ranking::formato($fila['porcentaje'] ?? 0, 1) }} %</div>
                <div class="mt-3 text-sm">Puesto <b>#{{ $fila['posicion'] ?? '—' }}</b> general</div>
                <div class="text-xs text-slate-500">{{ $fila['jurados_completos'] ?? 0 }} jurado(s) completaron la votación</div>
            </div>
            <form method="POST" action="{{ route('admin.proyectos.seleccion', $proyecto) }}">
                @csrf
                <button @class(['btn w-full', 'btn-acento' => ! $proyecto->seleccionado, 'btn-borde' => $proyecto->seleccionado])>
                    <x-icon name="star" class="size-4" />{{ $proyecto->seleccionado ? 'Quitar selección' : 'Marcar como seleccionado' }}
                </button>
            </form>
        </aside>
    </div>
</x-layout>
