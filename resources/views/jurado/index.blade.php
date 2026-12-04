<x-layout title="Mis votaciones">
@if (! $conv || $conv->enPreparacion())
    <div class="card mx-auto max-w-md p-8 text-center">
        <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-primario-50 text-primario"><x-icon name="calendar" class="size-7" /></div>
        <h1 class="text-xl font-bold">La votación todavía no está abierta</h1>
        <p class="mt-2 text-sm text-slate-500">Cuando la organización la habilite vas a ver acá los proyectos para evaluar.</p>
    </div>
@else
    @php
        $votados = $proyectos->where('estado_voto', 'votado')->count();
        $pct = $proyectos->count() ? round($votados / $proyectos->count() * 100) : 0;
    @endphp
    <div class="mb-6">
        <p class="text-sm font-semibold text-acento-600">{{ $conv->nombre }}</p>
        <h1 class="mt-1 text-2xl font-bold">Hola, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h1>
        <p class="mt-1 text-sm text-slate-500">
            @if ($conv->votacionAbierta())
                Puntuá cada proyecto del 1 al 5 en los seis criterios. Podés cambiar tus votos hasta que se cierre la votación.
            @else
                La votación está cerrada. Podés consultar tus votos.
            @endif
        </p>
        @if ($conv->estado === 'cerrada' && $conv->resultados_publicados)
            <a href="{{ route('jurado.resultados') }}" class="mt-4 flex items-center gap-3 rounded-2xl bg-gradient-to-r from-primario to-primario-700 p-4 text-white">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/15"><x-icon name="trophy" class="size-6" /></span>
                <span class="min-w-0 flex-1"><b class="block">¡Ya están los resultados!</b><span class="text-sm text-white/80">Mirá cómo quedó el ranking final</span></span>
                <x-icon name="chevron-right" class="size-5" />
            </a>
        @endif
        <div class="card mt-4 p-4">
            <div class="mb-2 flex justify-between text-sm"><span class="font-semibold">Tu avance</span><span class="text-slate-500">{{ $votados }} de {{ $proyectos->count() }}</span></div>
            <div class="h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-acento transition-all" style="width: {{ $pct }}%"></div></div>
        </div>
    </div>

    @foreach ($proyectos->groupBy('categoria') as $cat => $lista)
        <h2 class="mt-6 mb-3 text-xs font-bold tracking-wide text-slate-500 uppercase">{{ \App\Models\Proyecto::CATEGORIAS[$cat] ?? $cat }}</h2>
        <div class="space-y-2">
            @foreach ($lista as $p)
                <a href="{{ route('jurado.proyecto', $p) }}" class="card flex items-center gap-3 p-4 transition active:scale-[.99] hover:border-primario">
                    @switch($p->estado_voto)
                        @case('votado')
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="check" class="size-5" /></span>
                            @break
                        @case('parcial')
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-700">½</span>
                            @break
                        @default
                            <span class="size-9 shrink-0 rounded-full border-2 border-dashed border-slate-300"></span>
                    @endswitch
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-semibold">{{ $p->titulo }}</div>
                        <div class="truncate text-xs text-slate-500">{{ $p->responsable }} · {{ $p->modalidadLabel() }}</div>
                    </div>
                    <span class="shrink-0 text-xs font-semibold {{ $p->estado_voto === 'votado' ? 'text-emerald-700' : 'text-primario' }}">
                        {{ ['votado' => 'Votado', 'parcial' => 'Incompleto', 'pendiente' => 'Votar'][$p->estado_voto] }}
                    </span>
                    <x-icon name="chevron-right" class="size-4 shrink-0 text-slate-400" />
                </a>
            @endforeach
        </div>
    @endforeach
@endif
</x-layout>
