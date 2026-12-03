<x-layout title="Proyectos">
    <x-page-header title="Proyectos" :subtitle="$conv->nombre.' · '.$proyectos->count().' proyectos'">
        <x-slot:actions>
            <a href="{{ route('admin.proyectos.create') }}" class="btn btn-primario"><x-icon name="plus" class="size-4" />Agregar proyecto</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-5 flex flex-col gap-2 sm:flex-row">
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar por título o responsable" class="input pl-9">
        </div>
        <select name="categoria" class="input sm:w-56" onchange="this.form.submit()">
            <option value="">Todas las categorías</option>
            @foreach (\App\Models\Proyecto::CATEGORIAS as $k => $v)
                <option value="{{ $k }}" @selected(request('categoria') === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </form>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($proyectos as $p)
            <a href="{{ route('admin.proyectos.show', $p) }}" class="card group flex flex-col p-4 transition hover:border-primario">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="font-semibold group-hover:text-primario">{{ $p->titulo }}</h2>
                    @if ($p->seleccionado)<span class="badge shrink-0 bg-acento text-white"><x-icon name="star" class="size-3" />Seleccionado</span>@endif
                </div>
                <div class="mt-1 text-sm text-slate-500">{{ $p->responsable }}</div>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span class="badge bg-primario-50 text-primario">{{ $p->categoriaLabel() }}</span>
                    <span class="badge bg-slate-100 text-slate-600">{{ $p->modalidadLabel() }}</span>
                    <span class="badge ml-auto bg-white text-slate-500 ring-1 ring-slate-200">{{ $p->jurados_count }} jurado{{ $p->jurados_count === 1 ? '' : 's' }} votaron</span>
                </div>
            </a>
        @empty
            <div class="card p-8 text-center text-sm text-slate-500 md:col-span-2">
                No hay proyectos{{ request()->hasAny(['q', 'categoria']) ? ' que coincidan con la búsqueda' : ' cargados todavía' }}.
            </div>
        @endforelse
    </div>
</x-layout>
