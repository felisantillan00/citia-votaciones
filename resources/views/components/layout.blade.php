@props(['title' => null])
@php
    $user = auth()->user();
    $admin = $user?->esAdmin();
    $nav = $admin ? [
        ['admin.dashboard', 'Inicio', 'home', 'admin.dashboard'],
        ['admin.proyectos.index', 'Proyectos', 'folder', 'admin.proyectos.*'],
        ['admin.jurados.index', 'Jurados', 'users', 'admin.jurados.*'],
        ['admin.criterios.index', 'Criterios', 'sliders', 'admin.criterios.*'],
        ['admin.ranking', 'Ranking', 'trophy', 'admin.ranking*'],
    ] : [];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#3B45DB">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh {{ $admin ? 'pb-24 md:pb-0' : '' }}">
    @auth
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <x-logo />
                <span class="hidden border-l border-slate-200 pl-3 text-xs leading-tight font-semibold text-slate-500 sm:block">El Polo Incuba<br>Votación de proyectos</span>
            </a>

            @if ($admin)
            <nav class="ml-6 hidden items-center gap-1 md:flex">
                @foreach ($nav as [$route, $label, $icon, $pattern])
                    <a href="{{ route($route) }}" @class([
                        'relative rounded-lg px-3 py-2 text-sm font-semibold transition',
                        'text-primario bg-primario-50' => request()->routeIs($pattern),
                        'text-slate-600 hover:text-primario' => ! request()->routeIs($pattern),
                    ])>{{ $label }}</a>
                @endforeach
            </nav>
            @endif

            <div class="ml-auto flex items-center gap-1">
                <a href="{{ route('cuenta.edit') }}" class="hidden max-w-48 truncate rounded-lg px-2 py-2 text-sm text-slate-600 hover:text-primario sm:block" title="Mi cuenta">{{ $user->name }}</a>
                <a href="{{ route('cuenta.edit') }}" class="rounded-lg p-2.5 text-slate-500 hover:bg-slate-100 sm:hidden" aria-label="Mi cuenta"><x-icon name="key" /></a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg p-2.5 text-slate-500 hover:bg-slate-100 hover:text-primario" aria-label="Cerrar sesión" title="Cerrar sesión"><x-icon name="logout" /></button>
                </form>
            </div>
        </div>
    </header>
    @endauth

    <main class="mx-auto max-w-6xl px-4 py-6 sm:py-8">
        @if (session('ok'))
            <div class="mb-5 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                <x-icon name="check" class="mt-0.5 size-4 shrink-0" />{{ session('ok') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-5 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />{{ session('error') }}
            </div>
        @endif

        {{ $slot }}
    </main>

    @if ($admin)
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Navegación principal">
        <div class="grid grid-cols-5">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                @php $on = request()->routeIs($pattern); @endphp
                <a href="{{ route($route) }}" @class([
                    'relative flex flex-col items-center gap-1 py-2.5 text-[11px] font-semibold',
                    'text-primario' => $on, 'text-slate-500' => ! $on,
                ])>
                    @if ($on)<span class="absolute top-0 h-0.5 w-8 rounded-full bg-acento"></span>@endif
                    <x-icon :name="$icon" class="size-6" />{{ $label }}
                </a>
            @endforeach
        </div>
    </nav>
    @endif
</body>
</html>
