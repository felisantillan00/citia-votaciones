<x-layout title="Inicio">
@if (! $conv)
    <div class="card mx-auto max-w-lg p-8 text-center">
        <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-primario-50 text-primario"><x-icon name="calendar" class="size-7" /></div>
        <h1 class="text-xl font-bold">Todavía no hay una convocatoria</h1>
        <p class="mt-2 text-sm text-slate-500">Creá la convocatoria del año para cargar proyectos, jurados y criterios.</p>
        <a href="{{ route('admin.convocatorias.create') }}" class="btn btn-primario mt-6"><x-icon name="plus" class="size-4" />Crear convocatoria</a>
    </div>
@else
    <x-page-header :title="$conv->nombre" :subtitle="'Convocatoria '.$conv->anio">
        <x-slot:actions>
            <a href="{{ route('admin.convocatorias.index') }}" class="btn btn-borde">Convocatorias</a>
        </x-slot:actions>
    </x-page-header>
    <x-en-vivo class="-mt-3 mb-4" />

    {{-- Estado y acción principal --}}
    <section class="card mb-6 overflow-hidden">
        <div class="flex flex-wrap items-center gap-4 p-5">
            <div class="min-w-0 flex-1">
                <div class="mb-1 text-xs font-semibold tracking-wide text-slate-500 uppercase">Estado</div>
                <x-estado-badge :conv="$conv" class="text-sm" />
                <p class="mt-2 text-sm text-slate-600">
                    @switch($conv->estado)
                        @case('preparacion') Cargá proyectos, jurados y revisá los criterios. Cuando esté todo listo, abrí la votación. @break
                        @case('votacion') Los jurados pueden votar y modificar sus votos hasta que cierres la votación. @break
                        @default La votación está cerrada. Revisá el ranking y marcá los proyectos seleccionados.
                    @endswitch
                </p>
            </div>
            <form method="POST" action="{{ route('admin.convocatorias.estado', $conv) }}" class="flex flex-wrap gap-2">
                @csrf
                @if ($conv->enPreparacion())
                    <button name="estado" value="votacion" class="btn btn-acento w-full sm:w-auto" @disabled($problemas)>Abrir votación</button>
                @elseif ($conv->votacionAbierta())
                    <button name="estado" value="cerrada" class="btn btn-primario w-full sm:w-auto" onclick="return confirm('¿Cerrar la votación? Los jurados ya no podrán modificar sus votos.')">Cerrar votación</button>
                    <a href="{{ route('admin.resultados') }}" class="btn btn-borde w-full sm:w-auto" title="Pantalla de espera para proyectar mientras se vota">Pantalla de resultados</a>
                @else
                    <button name="estado" value="votacion" class="btn btn-borde w-full sm:w-auto" onclick="return confirm('¿Reabrir la votación?')">Reabrir votación</button>
                    <a href="{{ route('admin.ranking') }}" class="btn btn-borde w-full sm:w-auto">Ver ranking</a>
                    <a href="{{ route('admin.resultados') }}" class="btn btn-acento w-full sm:w-auto"><x-icon name="trophy" class="size-4" />Presentar resultados</a>
                @endif
            </form>
        </div>
        @if ($problemas)
            <ul class="space-y-1 border-t border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
                @foreach ($problemas as $p)<li class="flex gap-2"><x-icon name="alert" class="mt-0.5 size-4 shrink-0" />{{ $p }}</li>@endforeach
            </ul>
        @endif
    </section>

    <div data-vivo="resumen">
    {{-- Números --}}
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <a href="{{ route('admin.proyectos.index') }}" class="card p-4 hover:border-primario">
            <div class="text-3xl font-bold text-primario">{{ $nProyectos }}</div>
            <div class="text-sm text-slate-500">Proyectos</div>
        </a>
        <a href="{{ route('admin.jurados.index') }}" class="card p-4 hover:border-primario">
            <div class="text-3xl font-bold text-primario">{{ $jurados->count() }}</div>
            <div class="text-sm text-slate-500">Jurados activos</div>
        </a>
        <a href="{{ route('admin.criterios.index') }}" class="card p-4 hover:border-primario">
            <div class="text-3xl font-bold text-primario">{{ $conv->criterios->count() }}</div>
            <div class="text-sm text-slate-500">Criterios · {{ round($conv->sumaPesos() * 100) }} %</div>
        </a>
        <div class="card p-4">
            <div class="text-3xl font-bold text-acento-600">{{ $avance }}%</div>
            <div class="text-sm text-slate-500">Avance de votación</div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-acento" style="width: {{ $avance }}%"></div></div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card p-5">
            <h2 class="mb-4 font-semibold">Avance por jurado</h2>
            @forelse ($progreso as $p)
                @php $pct = $nProyectos ? round($p['completos'] / $nProyectos * 100) : 0; @endphp
                <div class="mb-3 last:mb-0">
                    <div class="mb-1 flex justify-between gap-2 text-sm">
                        <span class="truncate font-medium">{{ $p['jurado']->name }}</span>
                        <span class="shrink-0 text-slate-500">{{ $p['completos'] }}/{{ $nProyectos }}</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div @class(['h-full rounded-full', 'bg-primario' => $pct < 100, 'bg-emerald-500' => $pct >= 100]) style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">No hay jurados activos. <a class="font-semibold text-primario" href="{{ route('admin.jurados.create') }}">Agregar jurado</a></p>
            @endforelse
        </section>

        <section class="card p-5">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-semibold">Primeros del ranking</h2>
                <a href="{{ route('admin.ranking') }}" class="text-sm font-semibold text-primario">Ver todo</a>
            </div>
            @forelse ($top as $f)
                <div class="flex items-center gap-3 border-b border-slate-100 py-2.5 last:border-0">
                    <span @class(['flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-bold',
                        'bg-acento text-white' => $f['posicion'] === 1, 'bg-primario-50 text-primario' => $f['posicion'] > 1])>{{ $f['posicion'] }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-medium">{{ $f['proyecto']->titulo }}</div>
                        <div class="text-xs text-slate-500">{{ $f['proyecto']->categoriaLabel() }}</div>
                    </div>
                    <span class="font-bold text-primario">{{ \App\Services\Ranking::formato($f['puntaje']) }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Aún no hay proyectos cargados.</p>
            @endforelse
        </section>
    </div>
    </div>
@endif
</x-layout>
