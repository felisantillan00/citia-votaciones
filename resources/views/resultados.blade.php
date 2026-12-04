@use('App\Models\Proyecto')
@use('App\Services\Ranking')
@php
    $urlCategoria = fn ($cat) => match ($modo) {
        'admin' => route('admin.resultados', array_filter(['categoria' => $cat, 'previa' => $previa ? 1 : null])),
        'jurado' => route('jurado.resultados', array_filter(['categoria' => $cat])),
        default => route('resultados.publico', array_filter(['token' => $conv->token_publico, 'categoria' => $cat])),
    };
    // Orden visual del podio: 2.º a la izquierda, 1.º al centro, 3.º a la derecha.
    $porPuesto = $podio->keyBy('posicion');
    $columnas = [2, 1, 3];
    $alturas = [1 => 'h-36 sm:h-52 lg:h-64', 2 => 'h-24 sm:h-36 lg:h-44', 3 => 'h-16 sm:h-24 lg:h-32'];
@endphp
<x-presentacion title="Resultados" :conv="$conv" :modo="$modo">
    <x-slot:acciones>
        <button type="button" class="btn btn-borde hidden min-h-9 py-1.5 sm:inline-flex" data-podio-repetir title="Repetir la animación">Repetir</button>
        <button type="button" class="btn btn-borde hidden min-h-9 py-1.5 sm:inline-flex" data-podio-revelar title="Mostrar los puestos de a uno con la barra espaciadora o un clic">Modo revelación</button>
        <button type="button" class="btn btn-primario min-h-9 py-1.5" data-pantalla-completa title="Pantalla completa (Esc para salir)">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
            <span class="hidden sm:inline">Pantalla completa</span>
        </button>
    </x-slot:acciones>

    <div id="escenario" class="relative overflow-hidden" data-podio>
        <div class="mx-auto max-w-6xl px-4 py-8 sm:py-12">
            {{-- Título --}}
            <div class="text-center">
                <p @class(['text-xs font-bold tracking-widest uppercase sm:text-sm', 'text-acento-600' => ! $previa, 'text-amber-600' => $previa])>
                    {{ $previa ? 'Vista previa · resultados parciales' : 'Resultados finales' }}
                </p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-tinta sm:text-5xl">{{ $conv->nombre }}</h1>
                <p class="mt-2 text-sm text-slate-500 sm:text-base">{{ $categoria ? 'Categoría '.Proyecto::CATEGORIAS[$categoria] : 'Ranking general' }}</p>
            </div>

            {{-- Categorías --}}
            <nav class="mx-auto mt-6 flex max-w-lg gap-1 rounded-xl bg-slate-100 p-1 text-sm font-semibold" aria-label="Categoría">
                @foreach (['' => 'General'] + Proyecto::CATEGORIAS as $k => $v)
                    <a href="{{ $urlCategoria($k ?: null) }}" @class([
                        'flex-1 rounded-lg px-2 py-2 text-center whitespace-nowrap',
                        'bg-white text-primario shadow-sm' => ($categoria ?? '') === $k,
                        'text-slate-600 hover:text-primario' => ($categoria ?? '') !== $k,
                    ])>{{ $v }}</a>
                @endforeach
            </nav>

            @if ($podio->isEmpty())
                <p class="mt-16 text-center text-slate-500">No hay proyectos en esta categoría.</p>
            @else
                {{-- Podio --}}
                <section class="mt-10 grid grid-cols-3 items-end gap-2 sm:mt-14 sm:gap-5 lg:gap-8" aria-label="Podio">
                    @foreach ($columnas as $puesto)
                        @php $f = $porPuesto[$puesto] ?? null; @endphp
                        @if (! $f)
                            <div></div>
                            @continue
                        @endif
                        @php $p = $f['proyecto']; $primero = $puesto === 1; @endphp
                        <div class="podio-col oculto flex flex-col items-center" data-puesto="{{ $puesto }}">
                            <div class="podio-info mb-3 flex w-full flex-col items-center text-center sm:mb-4">
                                @if ($primero)
                                    <svg class="mb-1 size-8 text-acento sm:size-12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 7l4.5 4L12 4l4.5 7L21 7l-2 11H5z"/><path d="M5 20h14v1.5H5z"/></svg>
                                @endif
                                <span @class(['flex items-center justify-center rounded-full font-extrabold',
                                    'size-12 bg-acento text-xl text-white sm:size-16 sm:text-3xl' => $primero,
                                    'size-9 bg-primario-100 text-base text-primario sm:size-12 sm:text-xl' => ! $primero])>{{ $puesto }}°</span>
                                <h2 @class(['mt-2 line-clamp-3 font-bold break-words text-tinta',
                                    'text-base sm:text-2xl lg:text-3xl' => $primero, 'text-sm sm:text-lg lg:text-xl' => ! $primero])>{{ $p->titulo }}</h2>
                                <p class="mt-0.5 hidden text-xs text-slate-500 sm:block sm:text-sm">{{ $p->responsable }}</p>
                                @unless ($categoria)<p class="mt-0.5 text-[11px] text-slate-500 sm:text-xs">{{ $p->categoriaLabel() }}</p>@endunless
                                <p @class(['mt-1 font-extrabold tabular-nums',
                                    'text-2xl text-primario sm:text-4xl' => $primero, 'text-lg text-primario sm:text-2xl' => ! $primero])>
                                    {{ Ranking::formato($f['puntaje']) }}<span class="text-xs font-semibold text-slate-400 sm:text-sm"> / 5</span>
                                </p>
                                @if ($p->seleccionado)
                                    <span class="badge mt-1.5 bg-acento-50 text-[10px] text-acento-600 sm:text-xs"><x-icon name="star" class="size-3" />Seleccionado</span>
                                @endif
                            </div>
                            <div @class([
                                'podio-bloque relative flex w-full items-start justify-center rounded-t-2xl pt-3 sm:pt-5',
                                $alturas[$puesto],
                                'podio-brillo bg-gradient-to-b from-primario to-primario-700' => $primero,
                                'bg-gradient-to-b from-primario-600/80 to-primario-600' => $puesto === 2,
                                'bg-gradient-to-b from-primario-100 to-primario-100/70' => $puesto === 3,
                            ])>
                                @if ($primero)<span class="absolute inset-x-0 top-0 h-1.5 rounded-t-2xl bg-acento"></span>@endif
                                <span @class(['podio-numero font-extrabold', 'text-4xl text-white/90 sm:text-7xl' => $primero,
                                    'text-3xl text-white/80 sm:text-5xl' => $puesto === 2, 'text-2xl text-primario/60 sm:text-4xl' => $puesto === 3])>{{ $puesto }}</span>
                            </div>
                        </div>
                    @endforeach
                </section>
                <div class="h-2 rounded-b-xl bg-slate-200"></div>

                {{-- Del 4.º en adelante --}}
                @if ($resto->isNotEmpty())
                    <section class="podio-resto oculto mx-auto mt-10 max-w-4xl sm:mt-14" aria-label="Resto del ranking">
                        <h2 class="mb-3 text-sm font-bold tracking-wide text-slate-500 uppercase">Resto del ranking</h2>
                        <ol class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200">
                            @foreach ($resto as $f)
                                @php $p = $f['proyecto']; @endphp
                                <li class="flex items-center gap-3 px-4 py-3 sm:gap-5 sm:px-6 sm:py-4">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 font-bold text-slate-600 sm:size-11 sm:text-lg">{{ $f['posicion'] }}°</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate font-semibold sm:text-lg">{{ $p->titulo }}</div>
                                        <div class="truncate text-xs text-slate-500 sm:text-sm">{{ $p->responsable }}@unless ($categoria) · {{ $p->categoriaLabel() }}@endunless</div>
                                    </div>
                                    @if ($p->seleccionado)<x-icon name="star" class="size-5 shrink-0 text-acento" />@endif
                                    <div class="shrink-0 text-right">
                                        <div class="text-lg font-extrabold text-primario tabular-nums sm:text-2xl">{{ Ranking::formato($f['puntaje']) }}</div>
                                        <div class="text-[11px] text-slate-500 sm:text-xs">{{ Ranking::formato($f['porcentaje'], 1) }} %</div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            @endif

            <p class="mt-10 text-center text-xs text-slate-400">Puntaje de 1 a 5: promedio de los jurados en cada criterio, ponderado según las Bases y Condiciones.</p>
        </div>
    </div>

    {{-- Compartir (sólo admin) --}}
    @if ($modo === 'admin')
        <section class="mx-auto mb-12 max-w-4xl px-4">
            <div class="card p-5">
                <h2 class="font-semibold">Compartir los resultados</h2>
                @if ($conv->estado !== 'cerrada')
                    <p class="mt-1 text-sm text-slate-500">La votación sigue abierta: esto es una vista previa sólo para vos. Para compartir, cerrá la votación y publicá los resultados.</p>
                @elseif (! $conv->resultados_publicados)
                    <p class="mt-1 text-sm text-slate-500">Al publicar, los jurados ven los resultados desde su panel y se activa un link para compartir con el público (no hace falta iniciar sesión).</p>
                    <form method="POST" action="{{ route('admin.resultados.publicar') }}" class="mt-4">
                        @csrf
                        <button class="btn btn-acento w-full sm:w-auto">Publicar resultados</button>
                    </form>
                @else
                    @php $msg = "🏆 Resultados de {$conv->nombre} (CITIA)\n\nMirá el ranking final de los proyectos acá:\n{$linkPublico}"; @endphp
                    <p class="mt-1 text-sm text-emerald-700"><b>Publicados.</b> Los jurados los ven desde su panel y cualquiera con el link puede verlos.</p>
                    <div class="mt-4 space-y-3" data-compartir>
                        <textarea class="sr-only" data-mensaje readonly tabindex="-1">{{ $msg }}</textarea>
                        <input type="text" readonly value="{{ $linkPublico }}" class="input text-sm" aria-label="Link público" onclick="this.select()">
                        <div class="grid gap-2 sm:grid-cols-4">
                            <a href="https://wa.me/?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener" class="btn bg-[#25D366] text-white hover:bg-[#1ebe5b]">WhatsApp</a>
                            <button type="button" class="btn btn-borde" data-copiar><x-icon name="check" class="hidden size-4" data-ok />Copiar mensaje</button>
                            <button type="button" class="btn btn-borde hidden" data-compartir-nativo>Compartir…</button>
                            <form method="POST" action="{{ route('admin.resultados.publicar') }}">
                                @csrf
                                <button class="btn btn-peligro w-full" onclick="return confirm('¿Despublicar? El link y la vista de jurados dejan de mostrar los resultados.')">Despublicar</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif
</x-presentacion>
