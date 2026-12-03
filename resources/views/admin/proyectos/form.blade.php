@php $nuevo = ! $proyecto->exists; $act = old('actividades', $proyecto->actividades ?? []); @endphp
<x-layout :title="$nuevo ? 'Nuevo proyecto' : 'Editar proyecto'">
    <x-page-header :title="$nuevo ? 'Nuevo proyecto' : 'Editar proyecto'" :subtitle="$conv->nombre" />

    <form method="POST" action="{{ $nuevo ? route('admin.proyectos.store') : route('admin.proyectos.update', $proyecto) }}" class="card max-w-3xl space-y-5 p-5">
        @csrf
        @unless ($nuevo) @method('PUT') @endunless

        <x-field name="titulo" label="Título del proyecto" :value="$proyecto->titulo" required />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="responsable" label="Responsable / equipo" :value="$proyecto->responsable" required />
            <x-field name="email" label="Correo de contacto" type="email" inputmode="email" :value="$proyecto->email" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <fieldset>
                <legend class="label">Categoría <span class="text-acento-600">*</span></legend>
                <div class="grid gap-2">
                    @foreach (\App\Models\Proyecto::CATEGORIAS as $k => $v)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 px-3.5 py-3 text-sm has-checked:border-primario has-checked:bg-primario-50">
                            <input type="radio" name="categoria" value="{{ $k }}" class="size-4 accent-primario" @checked(old('categoria', $proyecto->categoria) === $k) required>
                            <span><b>{{ $v }}</b><br><span class="text-xs text-slate-500">{{ $k === 'crecimiento' ? 'Hasta 5 años de facturación' : 'Sin facturación o hasta 1 año' }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('categoria')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <fieldset>
                <legend class="label">Modalidad de incubación <span class="text-acento-600">*</span></legend>
                <div class="grid gap-2">
                    @foreach (\App\Models\Proyecto::MODALIDADES as $k => $v)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 px-3.5 py-3 text-sm has-checked:border-primario has-checked:bg-primario-50">
                            <input type="radio" name="modalidad" value="{{ $k }}" class="size-4 accent-primario" @checked(old('modalidad', $proyecto->modalidad) === $k) required>
                            <span><b>{{ $v }}</b><br><span class="text-xs text-slate-500">{{ $k === 'presencial' ? 'Necesita espacio en el Polo' : 'Sin espacio físico cotidiano' }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('modalidad')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
        </div>

        <fieldset>
            <legend class="label">Actividades que incluye</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Models\Proyecto::ACTIVIDADES as $a)
                    <label class="cursor-pointer rounded-full border border-slate-300 px-3 py-1.5 text-sm text-slate-600 has-checked:border-primario has-checked:bg-primario has-checked:text-white">
                        <input type="checkbox" name="actividades[]" value="{{ $a }}" class="sr-only" @checked(in_array($a, $act))>{{ $a }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="cuit" label="CUIT (si factura)" :value="$proyecto->cuit" inputmode="numeric" />
            <x-field name="video_url" label="Link al video pitch" type="url" :value="$proyecto->video_url" placeholder="https://" />
        </div>
        <x-field name="descripcion" label="Resumen del proyecto" type="textarea" rows="6" :value="$proyecto->descripcion"
            hint="Problema que resuelve, solución, mercado, estadío del producto... Lo ven los jurados al votar." />

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ $nuevo ? route('admin.proyectos.index') : route('admin.proyectos.show', $proyecto) }}" class="btn btn-borde">Cancelar</a>
            <button class="btn btn-primario">{{ $nuevo ? 'Agregar proyecto' : 'Guardar cambios' }}</button>
        </div>
    </form>
</x-layout>
