<x-layout title="Ingresar">
    <div class="flex min-h-[80dvh] flex-col items-center justify-center">
        <div class="w-full max-w-sm">
            <div class="mb-8 text-center">
                <x-logo class="scale-125" />
                <h1 class="mt-5 text-xl font-bold">El Polo Incuba</h1>
                <p class="mt-1 text-sm text-slate-500">Sistema de votación de proyectos</p>
            </div>

            <form method="POST" action="{{ url('/login') }}" class="card space-y-4 p-6 shadow-sm">
                @csrf
                <x-field name="email" label="Correo electrónico" type="email" autocomplete="username" inputmode="email" required autofocus />
                <x-field name="password" label="Contraseña" type="password" autocomplete="current-password" required />
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-primario"> Recordarme en este dispositivo
                </label>
                <button class="btn btn-primario w-full">Ingresar</button>
            </form>
            <p class="mt-6 text-center text-xs text-slate-400">Agencia Pampeana de Ciencias, Tecnologías e Innovación Abierta</p>
        </div>
    </div>
</x-layout>
