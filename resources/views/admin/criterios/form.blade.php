@php $nuevo = ! $criterio->exists; $bloqueado = ! $conv->enPreparacion(); @endphp
<x-layout :title="$nuevo ? 'Nuevo criterio' : 'Editar criterio'">
    <x-page-header :title="$nuevo ? 'Nuevo criterio' : 'Editar '.$criterio->codigo" />

    <form method="POST" action="{{ $nuevo ? route('admin.criterios.store') : route('admin.criterios.update', $criterio) }}" class="card max-w-2xl space-y-5 p-5">
        @csrf
        @unless ($nuevo) @method('PUT') @endunless

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-[8rem_1fr_8rem]">
            <x-field name="codigo" label="Código" :value="$criterio->codigo" required :readonly="$bloqueado" />
            <x-field name="peso" label="Ponderación (%)" type="number" step="0.01" min="0.01" max="100" inputmode="decimal"
                :value="$criterio->peso ? round($criterio->peso * 100, 2) : null" required :readonly="$bloqueado" hint="Ej.: 30 = × 0,3" />
            <x-field name="orden" label="Orden" type="number" min="0" inputmode="numeric" :value="$criterio->orden" class="col-span-2 sm:col-span-1" />
        </div>
        <x-field name="nombre" label="Nombre" :value="$criterio->nombre" required />
        <x-field name="descripcion" label="Qué se evalúa" type="textarea" :value="$criterio->descripcion" hint="Un ítem por línea. El jurado lo ve como guía al votar." />

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.criterios.index') }}" class="btn btn-borde">Cancelar</a>
            <button class="btn btn-primario">{{ $nuevo ? 'Agregar' : 'Guardar cambios' }}</button>
        </div>
    </form>
</x-layout>
