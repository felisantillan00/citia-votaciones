<x-layout title="Mi cuenta">
    <x-page-header title="Mi cuenta" :subtitle="$user->email" />
    <form method="POST" action="{{ route('cuenta.update') }}" class="card max-w-md space-y-4 p-5">
        @csrf @method('PUT')
        <h2 class="font-semibold">Cambiar contraseña</h2>
        <x-field name="password_actual" label="Contraseña actual" type="password" autocomplete="current-password" required />
        <x-field name="password" label="Nueva contraseña" type="password" autocomplete="new-password" hint="Mínimo 8 caracteres." required />
        <x-field name="password_confirmation" label="Repetir nueva contraseña" type="password" autocomplete="new-password" required />
        <button class="btn btn-primario w-full sm:w-auto">Guardar</button>
    </form>
</x-layout>
