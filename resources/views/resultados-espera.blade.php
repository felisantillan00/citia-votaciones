<x-presentacion title="Resultados" :conv="$conv" :modo="$modo">
    <noscript><meta http-equiv="refresh" content="20"></noscript>
    <main data-vivo="espera" data-vivo-recargar class="mx-auto flex min-h-[calc(100dvh-4rem)] max-w-3xl flex-col items-center justify-center px-4 py-10 text-center">
        <div class="relative mb-8 flex size-24 items-center justify-center">
            <span class="absolute inset-0 animate-ping rounded-full bg-acento/20 motion-reduce:animate-none"></span>
            <span class="relative flex size-24 items-center justify-center rounded-full bg-primario text-white"><x-icon name="trophy" class="size-11" /></span>
        </div>

        <p class="text-sm font-bold tracking-widest text-acento-600 uppercase">{{ $conv->nombre }}</p>

        @if (! $cerrada)
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-tinta sm:text-5xl">Los jurados todavía están votando</h1>
            <p class="mt-4 max-w-xl text-base text-slate-500 sm:text-lg">Los resultados se van a mostrar acá cuando termine la votación. Esta pantalla se actualiza sola cada 5 segundos.</p>

            <div class="mt-10 w-full max-w-md">
                <div class="mb-2 flex justify-between text-sm font-semibold text-slate-600">
                    <span>Avance de la votación</span><span>{{ $avance['porcentaje'] }} %</span>
                </div>
                <div class="h-4 overflow-hidden rounded-full bg-primario-50">
                    <div class="h-full rounded-full bg-gradient-to-r from-primario to-acento transition-all duration-700" style="width: {{ $avance['porcentaje'] }}%"></div>
                </div>
                <p class="mt-2 text-xs text-slate-400">{{ $avance['hechos'] }} de {{ $avance['total'] }} evaluaciones completas</p>
            </div>
        @else
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-tinta sm:text-5xl">La votación terminó</h1>
            <p class="mt-4 max-w-xl text-base text-slate-500 sm:text-lg">Los resultados todavía no se publicaron. Esta pantalla se actualiza sola cada 5 segundos.</p>
        @endif

        @if ($modo === 'admin')
            <div class="mt-12 flex w-full max-w-md flex-col gap-2 rounded-2xl border border-dashed border-slate-300 p-4 text-left">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Sólo lo ves vos (administración)</p>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <a href="{{ route('admin.resultados', ['previa' => 1]) }}" class="btn btn-borde flex-1">Ver vista previa parcial</a>
                    <form method="POST" action="{{ route('admin.convocatorias.estado', $conv) }}" class="flex-1">
                        @csrf
                        <button name="estado" value="cerrada" class="btn btn-primario w-full"
                            onclick="return confirm('¿Cerrar la votación? Los jurados ya no podrán modificar sus votos.')">Cerrar votación</button>
                    </form>
                </div>
            </div>
        @endif
    </main>
</x-presentacion>
