<x-layout title="Convocatorias">
    <x-page-header title="Convocatorias" subtitle="Se trabaja siempre sobre la más reciente. Las anteriores pueden borrarse al crear una nueva.">
        <x-slot:actions>
            <a href="{{ route('admin.convocatorias.create') }}" class="btn btn-primario"><x-icon name="plus" class="size-4" />Nueva convocatoria</a>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-3">
        @forelse ($convocatorias as $c)
            <div class="card flex flex-wrap items-center gap-3 p-4">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ $c->nombre }}</span>
                        <x-estado-badge :conv="$c" />
                        @if ($actual?->id === $c->id)<span class="badge bg-primario-50 text-primario">Vigente</span>@endif
                    </div>
                    <div class="mt-1 text-sm text-slate-500">Año {{ $c->anio }} · {{ $c->proyectos_count }} proyectos · creada el {{ $c->created_at->format('d/m/Y') }}</div>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.convocatorias.edit', $c) }}" class="btn btn-borde" aria-label="Editar"><x-icon name="edit" class="size-4" /></a>
                    <form method="POST" action="{{ route('admin.convocatorias.destroy', $c) }}" onsubmit="return confirm('¿Eliminar «{{ $c->nombre }}»? Se borran sus proyectos, criterios y votos. No se puede deshacer.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-peligro" aria-label="Eliminar"><x-icon name="trash" class="size-4" /></button>
                    </form>
                </div>
            </div>
        @empty
            <p class="card p-6 text-center text-sm text-slate-500">No hay convocatorias.</p>
        @endforelse
    </div>
</x-layout>
