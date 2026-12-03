@use('App\Models\Voto')
@use('App\Services\Ranking')
@php $abierta = $conv->votacionAbierta(); @endphp
<x-layout :title="$proyecto->titulo">
    <div class="mx-auto max-w-2xl">
        <div class="mb-3 flex items-center justify-between text-sm">
            <a href="{{ route('jurado.index') }}" class="inline-flex items-center gap-1 font-semibold text-primario"><x-icon name="chevron-left" class="size-4" />Proyectos</a>
            <span class="text-slate-500">{{ $posicion }} de {{ $total }}</span>
        </div>

        <section class="card mb-5 p-5">
            <div class="mb-2 flex flex-wrap gap-1.5">
                <span class="badge bg-primario-50 text-primario">{{ $proyecto->categoriaLabel() }}</span>
                <span class="badge bg-slate-100 text-slate-600">{{ $proyecto->modalidadLabel() }}</span>
            </div>
            <h1 class="text-xl font-bold sm:text-2xl">{{ $proyecto->titulo }}</h1>
            <p class="text-sm text-slate-500">{{ $proyecto->responsable }}</p>
            @if ($proyecto->descripcion)
                <details class="mt-3 group" open>
                    <summary class="cursor-pointer text-sm font-semibold text-primario">Resumen del proyecto</summary>
                    <p class="mt-2 text-sm whitespace-pre-line text-slate-700">{{ $proyecto->descripcion }}</p>
                </details>
            @endif
            @if ($proyecto->actividades)
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($proyecto->actividades as $a)<span class="badge bg-white text-slate-600 ring-1 ring-slate-200">{{ $a }}</span>@endforeach
                </div>
            @endif
            @if ($proyecto->video_url)
                <a href="{{ $proyecto->video_url }}" target="_blank" rel="noopener" class="btn btn-borde mt-4 w-full sm:w-auto"><x-icon name="video" class="size-4" />Ver video pitch</a>
            @endif
        </section>

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <b>Revisá tu voto:</b>
                <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('jurado.votar', $proyecto) }}" id="form-voto" data-pesos='@json($criterios->pluck('peso', 'id'))'>
            @csrf
            <div class="space-y-4">
                @foreach ($criterios as $c)
                    @php $valor = (int) old("puntajes.{$c->id}", $misVotos[$c->id] ?? 0); @endphp
                    <fieldset @class(['card p-4', 'border-red-300' => $errors->has("puntajes.{$c->id}")])>
                        <legend class="sr-only">{{ $c->codigo }} {{ $c->nombre }}</legend>
                        <div class="mb-3 flex items-start gap-3">
                            <span class="flex h-8 min-w-10 shrink-0 items-center justify-center rounded-lg bg-primario px-2 text-sm font-bold text-white">{{ $c->codigo }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-2">
                                    <h2 class="font-semibold">{{ $c->nombre }}</h2>
                                    <span class="text-xs font-semibold text-acento-600">{{ $c->porcentaje() }}</span>
                                </div>
                                @if ($c->items())
                                    <ul class="mt-1 space-y-0.5 text-xs text-slate-500">
                                        @foreach ($c->items() as $item)<li>→ {{ $item }}</li>@endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                        <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                            @foreach (Voto::ESCALA as $n => $e)
                                <label class="group relative cursor-pointer">
                                    <input type="radio" name="puntajes[{{ $c->id }}]" value="{{ $n }}" class="peer sr-only" @checked($valor === $n) @disabled(! $abierta)>
                                    <span class="flex flex-col items-center gap-0.5 rounded-xl border-2 border-slate-200 py-2 transition
                                        peer-checked:border-primario peer-checked:bg-primario-50 peer-focus-visible:ring-4 peer-focus-visible:ring-primario-100
                                        peer-disabled:cursor-default {{ $abierta ? 'hover:border-primario-100' : '' }}">
                                        <span class="text-2xl grayscale transition group-has-checked:grayscale-0 sm:text-3xl" aria-hidden="true">{{ $e['emoji'] }}</span>
                                        <span class="text-base font-bold text-slate-700">{{ $n }}</span>
                                    </span>
                                    <span class="sr-only">{{ $e['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="mt-1.5 flex justify-between px-1 text-[11px] text-slate-400"><span>Muy en desacuerdo</span><span>Muy de acuerdo</span></div>
                    </fieldset>
                @endforeach
            </div>

            {{-- Barra fija inferior con el puntaje ponderado en vivo --}}
            <div class="sticky bottom-0 z-20 -mx-4 mt-5 border-t border-slate-200 bg-white/95 px-4 py-3 pb-[max(.75rem,env(safe-area-inset-bottom))] backdrop-blur">
                <div class="mx-auto flex max-w-2xl items-center gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="text-xs text-slate-500">Tu puntaje ponderado</div>
                        <div class="text-xl font-extrabold text-primario"><span id="puntaje-vivo">{{ Ranking::formato($miPuntaje) }}</span> <span class="text-sm font-semibold text-slate-400">/ 5</span></div>
                        <div class="text-[11px] text-slate-500"><span id="faltan"></span></div>
                    </div>
                    @if ($abierta)
                        <button class="btn btn-primario px-6">Guardar voto</button>
                    @else
                        <span class="badge bg-slate-100 text-slate-600">Votación cerrada</span>
                    @endif
                </div>
            </div>
        </form>

        <div class="mt-4 flex justify-between gap-2">
            @if ($anterior)<a href="{{ route('jurado.proyecto', $anterior) }}" class="btn btn-borde"><x-icon name="chevron-left" class="size-4" />Anterior</a>@else<span></span>@endif
            @if ($siguiente)<a href="{{ route('jurado.proyecto', $siguiente) }}" class="btn btn-borde">Siguiente<x-icon name="chevron-right" class="size-4" /></a>@endif
        </div>
    </div>
</x-layout>
