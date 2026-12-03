<x-layout title="Jurados">
    <x-page-header title="Jurados" subtitle="Cada jurado ingresa con su correo y contraseña y sólo puede votar.">
        <x-slot:actions>
            <a href="{{ route('admin.jurados.create') }}" class="btn btn-primario"><x-icon name="plus" class="size-4" />Agregar jurado</a>
        </x-slot:actions>
    </x-page-header>

    @if ($acceso && $acceso['jurado'])
        @include('admin.jurados._compartir')
    @endif

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($jurados as $j)
            @php $pct = $nProyectos ? round($j->proyectos_votados / $nProyectos * 100) : 0; @endphp
            <div @class(['card p-4', 'opacity-60' => ! $j->activo])>
                <div class="flex items-start gap-3">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-primario-50 font-bold text-primario">
                        {{ mb_strtoupper(mb_substr($j->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $j->name }}</span>
                            @unless ($j->activo)<span class="badge bg-slate-100 text-slate-600">Inactivo</span>@endunless
                        </div>
                        <div class="truncate text-sm text-slate-500">{{ $j->email }}</div>
                        @if ($j->institucion || $j->telefono)<div class="text-xs text-slate-500">{{ collect([$j->institucion, $j->telefono])->filter()->join(' · ') }}</div>@endif
                    </div>
                </div>
                <div class="mt-3">
                    <div class="mb-1 flex justify-between text-xs text-slate-500"><span>Proyectos votados</span><span>{{ $j->proyectos_votados }}/{{ $nProyectos }}</span></div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-primario" style="width: {{ $pct }}%"></div></div>
                </div>
                <div class="mt-3 flex gap-2">
                    <a href="{{ route('admin.jurados.edit', $j) }}" class="btn btn-borde min-h-9 flex-1 py-1.5"><x-icon name="edit" class="size-4" />Editar</a>
                    <a href="{{ route('admin.jurados.edit', [$j, 'reenviar' => 1]) }}#f_password" class="btn btn-borde min-h-9 py-1.5" title="Generar una contraseña nueva y compartir el acceso"><x-icon name="key" class="size-4" /><span class="sr-only sm:not-sr-only">Reenviar acceso</span></a>
                    <form method="POST" action="{{ route('admin.jurados.destroy', $j) }}" onsubmit="return confirm('¿Eliminar a {{ $j->name }}? También se borran sus votos. Si sólo querés que no vote, marcalo como inactivo.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-peligro min-h-9 py-1.5" aria-label="Eliminar"><x-icon name="trash" class="size-4" /></button>
                    </form>
                </div>
            </div>
        @empty
            <p class="card p-8 text-center text-sm text-slate-500 md:col-span-2">No hay jurados cargados.</p>
        @endforelse
    </div>
</x-layout>
