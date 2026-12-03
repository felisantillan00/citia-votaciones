@php
    $j = $acceso['jurado'];
    $nombre = \Illuminate\Support\Str::before(trim($j->name), ' ') ?: $j->name;
    $convocatoria = $conv?->nombre ?? 'El Polo Incuba';
    $mensaje = "¡Hola {$nombre}! 👋\n\n"
        ."Te invitamos a participar como *jurado* de la convocatoria *{$convocatoria}* de CITIA, "
        ."para evaluar y elegir los próximos proyectos que se incubarán en el Polo Científico Tecnológico.\n\n"
        ."Podés votar desde el celular o la compu:\n"
        ."🔗 ".route('login')."\n"
        ."👤 Usuario: {$j->email}\n"
        ."🔑 Contraseña: {$acceso['password']}\n\n"
        ."Cuando ingreses, te recomendamos cambiar la contraseña desde el ícono de la llave 🔐. ¡Gracias por sumarte!";
    $wa = 'https://wa.me/'.($j->whatsapp() ?? '').'?text='.rawurlencode($mensaje);
@endphp
<section class="card mb-6 overflow-hidden border-primario" data-compartir>
    <div class="flex items-start gap-3 bg-primario-50 px-5 py-4">
        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primario text-white"><x-icon name="key" class="size-5" /></div>
        <div class="min-w-0">
            <h2 class="font-semibold">Compartí el acceso con {{ $j->name }}</h2>
            <p class="text-sm text-slate-600">La contraseña se muestra <b>sólo esta vez</b>. Si la perdés, poné una nueva desde <i>Editar</i>.</p>
        </div>
    </div>
    <div class="space-y-4 p-5">
        <textarea readonly rows="9" class="input font-sans text-sm" data-mensaje aria-label="Mensaje para el jurado">{{ $mensaje }}</textarea>
        <div class="grid gap-2 sm:grid-cols-3">
            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn bg-[#25D366] text-white hover:bg-[#1ebe5b]">
                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg>
                {{ $j->whatsapp() ? 'Enviar por WhatsApp' : 'WhatsApp (elegir contacto)' }}
            </a>
            <button type="button" class="btn btn-borde" data-copiar><x-icon name="check" class="hidden size-4" data-ok />Copiar mensaje</button>
            <button type="button" class="btn btn-borde hidden" data-compartir-nativo>Compartir…</button>
        </div>
        @unless ($j->whatsapp())
            <p class="hint">Tip: si cargás el teléfono del jurado, el botón abre directo su chat.</p>
        @endunless
    </div>
</section>
