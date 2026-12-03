@php $nueva = ! $convocatoria->exists; @endphp
<x-layout :title="$nueva ? 'Nueva convocatoria' : 'Editar convocatoria'">
    <x-page-header :title="$nueva ? 'Nueva convocatoria' : 'Editar convocatoria'" />

    <form method="POST" action="{{ $nueva ? route('admin.convocatorias.store') : route('admin.convocatorias.update', $convocatoria) }}" class="card max-w-2xl space-y-5 p-5">
        @csrf
        @unless ($nueva) @method('PUT') @endunless

        <div class="grid gap-4 sm:grid-cols-[1fr_8rem]">
            <x-field name="nombre" label="Nombre" :value="$convocatoria->nombre" required />
            <x-field name="anio" label="Año" type="number" inputmode="numeric" :value="$convocatoria->anio" required />
        </div>
        <x-field name="descripcion" label="Descripción (opcional)" type="textarea" :value="$convocatoria->descripcion" />

        @if ($nueva)
            <fieldset class="space-y-3 rounded-xl bg-primario-50 p-4">
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" name="copiar_criterios" value="1" class="mt-0.5 size-5 accent-primario" @checked(old('copiar_criterios', true))>
                    <span><b>Copiar los criterios de la convocatoria anterior.</b> Si no hay anterior, se cargan los C1–C6 de las Bases (30/20/20/15/10/5 %).</span>
                </label>
                @if ($hayAnterior)
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" name="eliminar_anteriores" value="1" class="mt-0.5 size-5 accent-acento" @checked(old('eliminar_anteriores', true))>
                    <span><b>Eliminar las convocatorias anteriores</b> con sus proyectos y votos. Descargá antes el ranking si lo necesitás.</span>
                </label>
                @endif
            </fieldset>
        @endif

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ url()->previous() }}" class="btn btn-borde">Cancelar</a>
            <button class="btn btn-primario" @if($nueva && $hayAnterior) onclick="return !this.form.eliminar_anteriores.checked || confirm('Se eliminarán las convocatorias anteriores con todos sus votos. ¿Continuar?')" @endif>
                {{ $nueva ? 'Crear convocatoria' : 'Guardar cambios' }}
            </button>
        </div>
    </form>
</x-layout>
