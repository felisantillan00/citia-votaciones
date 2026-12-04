@use('App\Services\Ranking')
<x-layout title="Ranking">
    <x-page-header title="Ranking" :subtitle="$conv->nombre.' · promedio de '.$nJurados.' jurado(s) activos'">
        <x-slot:actions>
            <a href="{{ route('admin.ranking.exportar') }}" class="btn btn-borde"><x-icon name="download" class="size-4" />Exportar CSV</a>
            <a href="{{ route('admin.resultados') }}" class="btn btn-acento"><x-icon name="trophy" class="size-4" />Presentar resultados</a>
        </x-slot:actions>
    </x-page-header>
    <x-en-vivo class="-mt-3 mb-4" />

    <div class="mb-5 flex gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1 text-sm font-semibold">
        @foreach (['' => 'General'] + \App\Models\Proyecto::CATEGORIAS as $k => $v)
            <a href="{{ route('admin.ranking', $k ? ['categoria' => $k] : []) }}" @class([
                'flex-1 rounded-lg px-3 py-2 text-center whitespace-nowrap',
                'bg-white text-primario shadow-sm' => ($categoria ?? '') === $k,
                'text-slate-600' => ($categoria ?? '') !== $k,
            ])>{{ $v }}</a>
        @endforeach
    </div>

    <div data-vivo="aviso">
    @if ($conv->votacionAbierta())
        <p class="mb-4 rounded-xl bg-acento-50 px-4 py-3 text-sm text-acento-600">La votación sigue abierta: el ranking es parcial y puede cambiar.</p>
    @endif

    </div>

    <details class="mb-5 text-sm text-slate-600">
        <summary class="cursor-pointer font-semibold text-primario">¿Cómo se calcula?</summary>
        <p class="mt-2">Para cada criterio se promedian los puntajes (1 a 5) de los jurados que votaron, así que ningún promedio supera 5.
            El puntaje final es la suma de cada promedio multiplicado por su ponderación:
            {{ $criterios->map(fn ($c) => $c->codigo.' × '.rtrim(rtrim(number_format($c->peso, 4, ',', ''), '0'), ','))->join(' + ') }}.
            Los empates se resuelven por los criterios de mayor peso.</p>
    </details>

    <div data-vivo="ranking">
    {{-- Móvil: tarjetas --}}
    <div class="space-y-3 md:hidden">
        @forelse ($filas as $f)
            @php $p = $f['proyecto']; @endphp
            <div @class(['card p-4', 'border-acento ring-1 ring-acento' => $p->seleccionado])>
                <div class="flex items-start gap-3">
                    <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full font-bold',
                        'bg-acento text-white' => $f['posicion'] === 1, 'bg-primario-50 text-primario' => $f['posicion'] > 1])>{{ $f['posicion'] }}</span>
                    <a href="{{ route('admin.proyectos.show', $p) }}" class="min-w-0 flex-1">
                        <div class="font-semibold">{{ $p->titulo }}</div>
                        <div class="text-xs text-slate-500">{{ $p->categoriaLabel() }} · {{ $f['jurados_completos'] }}/{{ $nJurados }} jurados</div>
                    </a>
                    <div class="text-right">
                        <div class="text-2xl leading-none font-extrabold text-primario">{{ Ranking::formato($f['puntaje']) }}</div>
                        <div class="text-xs text-slate-500">{{ Ranking::formato($f['porcentaje'], 1) }} %</div>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-6 gap-1 text-center text-xs">
                    @foreach ($criterios as $c)
                        <div class="rounded-lg bg-slate-50 py-1.5"><div class="font-semibold text-slate-500">{{ $c->codigo }}</div>{{ Ranking::formato($f['promedios'][$c->id], 1) }}</div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('admin.proyectos.seleccion', $p) }}" class="mt-3">
                    @csrf
                    <button @class(['btn min-h-9 w-full py-1.5', 'btn-acento' => $p->seleccionado, 'btn-borde' => ! $p->seleccionado])>
                        <x-icon name="star" class="size-4" />{{ $p->seleccionado ? 'Seleccionado para incubar' : 'Marcar como seleccionado' }}
                    </button>
                </form>
            </div>
        @empty
            <p class="card p-8 text-center text-sm text-slate-500">No hay proyectos en esta categoría.</p>
        @endforelse
    </div>

    {{-- Escritorio: tabla --}}
    <div class="card hidden overflow-x-auto md:block">
        <table class="tabla">
            <thead><tr>
                <th class="w-12">#</th><th>Proyecto</th>
                @foreach ($criterios as $c)<th class="text-center" title="{{ $c->nombre }}">{{ $c->codigo }}<br><span class="font-normal normal-case">{{ $c->porcentaje() }}</span></th>@endforeach
                <th class="text-right">Final</th><th class="text-center">Jurados</th><th class="text-center">Selección</th>
            </tr></thead>
            <tbody>
            @forelse ($filas as $f)
                @php $p = $f['proyecto']; @endphp
                <tr @class(['bg-acento-50' => $p->seleccionado])>
                    <td><span @class(['flex size-8 items-center justify-center rounded-full text-sm font-bold',
                        'bg-acento text-white' => $f['posicion'] === 1, 'bg-primario-50 text-primario' => $f['posicion'] > 1])>{{ $f['posicion'] }}</span></td>
                    <td><a href="{{ route('admin.proyectos.show', $p) }}" class="font-semibold hover:text-primario">{{ $p->titulo }}</a>
                        <div class="text-xs text-slate-500">{{ $p->categoriaLabel() }} · {{ $p->modalidadLabel() }}</div></td>
                    @foreach ($criterios as $c)<td class="text-center tabular-nums">{{ Ranking::formato($f['promedios'][$c->id]) }}</td>@endforeach
                    <td class="text-right"><span class="text-lg font-extrabold text-primario tabular-nums">{{ Ranking::formato($f['puntaje'], 3) }}</span>
                        <div class="text-xs text-slate-500">{{ Ranking::formato($f['porcentaje'], 1) }} %</div></td>
                    <td class="text-center text-slate-600">{{ $f['jurados_completos'] }}/{{ $nJurados }}</td>
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.proyectos.seleccion', $p) }}">
                            @csrf
                            <button title="{{ $p->seleccionado ? 'Quitar selección' : 'Marcar como seleccionado' }}" @class(['rounded-lg p-2',
                                'text-acento' => $p->seleccionado, 'text-slate-300 hover:text-acento' => ! $p->seleccionado])>
                                <x-icon name="star" class="size-6 {{ $p->seleccionado ? 'fill-acento' : '' }}" />
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ 5 + $criterios->count() }}" class="py-8 text-center text-slate-500">No hay proyectos en esta categoría.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    </div>
</x-layout>
