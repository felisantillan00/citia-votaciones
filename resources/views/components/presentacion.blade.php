@props(['title', 'conv', 'modo', 'refrescar' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#3B45DB">
    @if ($refrescar)<meta http-equiv="refresh" content="{{ $refrescar }}">@endif
    @if ($modo === 'publico')<meta name="robots" content="noindex">@endif
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-white">
    <header class="border-b border-slate-200">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4">
            <x-logo />
            <span class="hidden border-l border-slate-200 pl-3 text-xs leading-tight font-semibold text-slate-500 sm:block">El Polo Incuba<br>Resultados</span>
            <div class="ml-auto flex items-center gap-2">
                @if ($modo === 'admin')
                    <a href="{{ route('admin.ranking') }}" class="btn btn-borde min-h-9 py-1.5"><x-icon name="chevron-left" class="size-4" />Panel</a>
                @elseif ($modo === 'jurado')
                    <a href="{{ route('jurado.index') }}" class="btn btn-borde min-h-9 py-1.5"><x-icon name="chevron-left" class="size-4" />Mis votaciones</a>
                @endif
                {{ $acciones ?? '' }}
            </div>
        </div>
    </header>

    @if (session('ok') || session('error'))
        <div class="mx-auto max-w-6xl px-4 pt-4">
            <div @class(['rounded-xl border px-4 py-3 text-sm',
                'border-emerald-200 bg-emerald-50 text-emerald-800' => session('ok'),
                'border-red-200 bg-red-50 text-red-700' => session('error')])>{{ session('ok') ?? session('error') }}</div>
        </div>
    @endif

    {{ $slot }}
</body>
</html>
