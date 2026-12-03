@props(['conv'])
@php
    $cls = ['preparacion' => 'bg-amber-100 text-amber-800', 'votacion' => 'bg-acento-100 text-acento-600', 'cerrada' => 'bg-slate-100 text-slate-700'][$conv->estado] ?? '';
@endphp
<span {{ $attributes->merge(['class' => 'badge '.$cls]) }}>
    @if ($conv->votacionAbierta())<span class="size-1.5 animate-pulse rounded-full bg-acento"></span>@endif
    {{ $conv->estadoLabel() }}
</span>
