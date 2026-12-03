@php $nuevo = ! $jurado->exists; @endphp
<x-layout :title="$nuevo ? 'Nuevo jurado' : 'Editar jurado'">
    <x-page-header :title="$nuevo ? 'Nuevo jurado' : 'Editar jurado'" />

    <form method="POST" action="{{ $nuevo ? route('admin.jurados.store') : route('admin.jurados.update', $jurado) }}" class="card max-w-2xl space-y-5 p-5">
        @csrf
        @unless ($nuevo) @method('PUT') @endunless

        <x-field name="name" label="Nombre y apellido" :value="$jurado->name" required />
        <x-field name="email" label="Correo electrónico (usuario)" type="email" inputmode="email" autocomplete="off" :value="$jurado->email" required />
        <div>
            <label for="f_institucion" class="label">Institución que representa</label>
            <input id="f_institucion" name="institucion" list="instituciones" value="{{ old('institucion', $jurado->institucion) }}" class="input" placeholder="Elegí o escribí una">
            <datalist id="instituciones">
                @foreach (\App\Models\User::INSTITUCIONES as $i)<option value="{{ $i }}">@endforeach
            </datalist>
            @error('institucion')<p class="error">{{ $message }}</p>@enderror
        </div>
        <x-field name="telefono" label="Celular (opcional)" type="tel" inputmode="tel" autocomplete="off" :value="$jurado->telefono"
            placeholder="Ej.: 2302 412345" hint="Código de área + número, sin 0 ni 15. Sirve para mandarle el acceso directo por WhatsApp." />

        @if (request('reenviar'))
            <p class="rounded-xl bg-primario-50 px-4 py-3 text-sm text-primario-700">Generá una contraseña nueva y guardá: después vas a poder mandarle el acceso.</p>
        @endif
        <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-semibold text-slate-700">{{ $nuevo ? 'Acceso del jurado' : 'Cambiar contraseña' }}</span>
            <button type="button" class="btn btn-borde min-h-9 py-1.5" data-generar-clave><x-icon name="key" class="size-4" />Generar contraseña</button>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="password" label="{{ $nuevo ? 'Contraseña' : 'Nueva contraseña' }}" type="password" autocomplete="new-password"
                :hint="$nuevo ? 'Mínimo 8 caracteres.' : 'Dejala vacía para no cambiarla.'" :required="$nuevo" />
            <x-field name="password_confirmation" label="Repetir contraseña" type="password" autocomplete="new-password" :required="$nuevo" />
        </div>
        <label class="flex items-center gap-3 text-sm">
            <input type="hidden" name="activo" value="0">
            <input type="checkbox" name="activo" value="1" class="size-5 accent-primario" @checked(old('activo', $jurado->activo))>
            <span><b>Activo</b> — puede ingresar y votar en la convocatoria vigente.</span>
        </label>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.jurados.index') }}" class="btn btn-borde">Cancelar</a>
            <button class="btn btn-primario">{{ $nuevo ? 'Crear jurado' : 'Guardar cambios' }}</button>
        </div>
    </form>
</x-layout>
