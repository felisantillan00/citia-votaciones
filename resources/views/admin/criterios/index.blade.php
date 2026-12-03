@php $ok = $conv->pesosValidos(); @endphp
<x-layout title="Criterios">
    <x-page-header title="Criterios de evaluación" subtitle="Cada criterio se puntúa de 1 a 5 y se multiplica por su ponderación.">
        <x-slot:actions>
            @if ($conv->enPreparacion())
                <a href="{{ route('admin.criterios.create') }}" class="btn btn-primario"><x-icon name="plus" class="size-4" />Agregar criterio</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div @class(['mb-5 flex items-center justify-between gap-3 rounded-xl px-4 py-3 text-sm',
        'bg-emerald-50 text-emerald-800' => $ok, 'bg-amber-50 text-amber-800' => ! $ok])>
        <span>Suma de ponderaciones: <b>{{ round($conv->sumaPesos() * 100, 2) }} %</b></span>
        <span>{{ $ok ? 'Correcto: el puntaje final va de 1 a 5.' : 'Debe sumar 100 % para abrir la votación.' }}</span>
    </div>

    @unless ($conv->enPreparacion())
        <p class="mb-4 text-sm text-slate-500">La votación ya se abrió: sólo se pueden corregir nombres y descripciones.</p>
    @endunless

    <div class="space-y-3">
        @forelse ($criterios as $c)
            <div class="card flex gap-4 p-4">
                <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-xl bg-primario text-white">
                    <span class="text-sm font-bold">{{ $c->codigo }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="font-semibold">{{ $c->nombre }}</h2>
                        <span class="badge bg-acento-50 text-acento-600">× {{ rtrim(rtrim(number_format($c->peso, 4, ',', ''), '0'), ',') }} · {{ $c->porcentaje() }}</span>
                    </div>
                    @if ($c->items())
                        <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-sm text-slate-600">
                            @foreach ($c->items() as $item)<li>{{ $item }}</li>@endforeach
                        </ul>
                    @endif
                    <div class="mt-3 flex gap-2">
                        <a href="{{ route('admin.criterios.edit', $c) }}" class="btn btn-borde min-h-9 py-1.5"><x-icon name="edit" class="size-4" />Editar</a>
                        @if ($conv->enPreparacion())
                        <form method="POST" action="{{ route('admin.criterios.destroy', $c) }}" onsubmit="return confirm('¿Eliminar el criterio {{ $c->codigo }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-peligro min-h-9 py-1.5"><x-icon name="trash" class="size-4" />Eliminar</button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <p class="card p-6 text-center text-sm text-slate-500">No hay criterios cargados.</p>
        @endforelse
    </div>
</x-layout>
