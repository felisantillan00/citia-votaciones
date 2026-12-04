// Puntaje ponderado en vivo en la pantalla de votación del jurado.
const form = document.getElementById('form-voto');

if (form) {
    const pesos = JSON.parse(form.dataset.pesos || '{}');
    const salida = document.getElementById('puntaje-vivo');
    const faltan = document.getElementById('faltan');

    const actualizar = () => {
        let total = 0;
        let pendientes = 0;
        for (const [id, peso] of Object.entries(pesos)) {
            const marcado = form.querySelector(`input[name="puntajes[${id}]"]:checked`);
            if (marcado) total += Number(marcado.value) * Number(peso);
            else pendientes++;
        }
        salida.textContent = pendientes === Object.keys(pesos).length
            ? '—'
            : total.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        faltan.textContent = pendientes ? `Faltan ${pendientes} criterio${pendientes > 1 ? 's' : ''}` : 'Todos los criterios puntuados';
    };

    form.addEventListener('change', actualizar);
    actualizar();
}

// Generar una contraseña fácil de dictar (sin caracteres que se confunden: 0/O, 1/l/I).
document.querySelectorAll('[data-generar-clave]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const letras = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
        const digitos = '23456789';
        const azar = (set, n) => Array.from(crypto.getRandomValues(new Uint32Array(n)), (x) => set[x % set.length]).join('');
        const clave = `${azar(letras, 4)}-${azar(digitos, 4)}-${azar(letras, 4)}`;

        const form = btn.closest('form');
        ['password', 'password_confirmation'].forEach((name) => {
            const input = form.querySelector(`[name="${name}"]`);
            input.value = clave;
            input.type = 'text'; // que el admin la vea antes de guardar
        });
    });
});

// Tarjeta "Compartí el acceso": copiar y menú nativo de compartir del celular.
document.querySelectorAll('[data-compartir]').forEach((card) => {
    const texto = card.querySelector('[data-mensaje]').value;

    const copiar = card.querySelector('[data-copiar]');
    copiar.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(texto);
        } catch {
            const area = card.querySelector('[data-mensaje]');
            area.select();
            document.execCommand('copy');
        }
        copiar.querySelector('[data-ok]').classList.remove('hidden');
        copiar.lastChild.textContent = '¡Copiado!';
        setTimeout(() => {
            copiar.querySelector('[data-ok]').classList.add('hidden');
            copiar.lastChild.textContent = 'Copiar mensaje';
        }, 2500);
    });

    const nativo = card.querySelector('[data-compartir-nativo]');
    if (navigator.share) {
        nativo.classList.remove('hidden');
        nativo.addEventListener('click', () => navigator.share({ text: texto }).catch(() => {}));
    }
});

// ---------- Podio de resultados ----------
const escenario = document.querySelector('[data-podio]');

if (escenario) {
    const sinMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const pasos = [
        ...[3, 2, 1].map((n) => escenario.querySelector(`[data-puesto="${n}"]`)).filter(Boolean),
        escenario.querySelector('.podio-resto'),
    ].filter(Boolean);
    let siguiente = 0;
    let modoRevelacion = false;
    let timers = [];

    const confeti = () => {
        if (sinMovimiento) return;
        const colores = ['#3B45DB', '#FC4BFB', '#FFC93C', '#7C83FF', '#2EC4B6'];
        for (let i = 0; i < 110; i++) {
            const c = document.createElement('span');
            c.className = 'confeti';
            c.style.left = `${Math.random() * 100}%`;
            c.style.background = colores[i % colores.length];
            c.style.setProperty('--dur', `${2.2 + Math.random() * 2.2}s`);
            c.style.setProperty('--dx', `${(Math.random() - 0.5) * 240}px`);
            c.style.setProperty('--rot', `${360 + Math.random() * 720}deg`);
            c.style.animationDelay = `${Math.random() * 0.6}s`;
            escenario.appendChild(c);
            setTimeout(() => c.remove(), 5200);
        }
    };

    const mostrar = (el) => {
        el.classList.remove('oculto');
        if (el.dataset.puesto === '1') setTimeout(confeti, 700);
    };

    const ocultarTodo = () => {
        timers.forEach(clearTimeout);
        timers = [];
        pasos.forEach((el) => el.classList.add('oculto'));
        siguiente = 0;
    };

    const animar = () => {
        ocultarTodo();
        if (sinMovimiento) {
            pasos.forEach((el) => el.classList.remove('oculto'));
            return;
        }
        [400, 1300, 2400, 3600].forEach((ms, i) => {
            if (pasos[i]) timers.push(setTimeout(() => mostrar(pasos[i]), ms));
        });
    };

    const avanzar = () => {
        if (siguiente < pasos.length) mostrar(pasos[siguiente++]);
    };

    // Modo revelación: cada clic / espacio / flecha derecha muestra el siguiente puesto.
    const botonRevelar = document.querySelector('[data-podio-revelar]');
    botonRevelar?.addEventListener('click', () => {
        modoRevelacion = !modoRevelacion;
        botonRevelar.classList.toggle('btn-acento', modoRevelacion);
        botonRevelar.classList.toggle('btn-borde', !modoRevelacion);
        botonRevelar.textContent = modoRevelacion ? 'Revelando… (espacio)' : 'Modo revelación';
        modoRevelacion ? ocultarTodo() : animar();
        botonRevelar.blur();
    });
    escenario.addEventListener('click', (e) => {
        if (modoRevelacion && !e.target.closest?.('a, button')) avanzar();
    });
    document.addEventListener('keydown', (e) => {
        if (!modoRevelacion || e.target.closest?.('input, textarea')) return;
        if ([' ', 'ArrowRight', 'Enter', 'PageDown'].includes(e.key)) {
            e.preventDefault();
            avanzar();
        }
    });

    document.querySelector('[data-podio-repetir]')?.addEventListener('click', () => {
        modoRevelacion ? ocultarTodo() : animar();
    });

    document.querySelector('[data-pantalla-completa]')?.addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else escenario.requestFullscreen?.().catch(() => {});
    });

    animar();
}

// ---------- Actualización en vivo ----------
// Cada zona marcada con data-vivo="nombre" se refresca pidiendo la misma página
// y reemplazando sólo esa parte, sin recargar ni perder la posición del scroll.
// Si la página nueva ya no tiene una zona marcada con data-vivo-recargar
// (por ejemplo, se cerró la votación y la espera pasó al podio), recarga completa.
const zonasVivo = document.querySelectorAll('[data-vivo]');

if (zonasVivo.length) {
    const INTERVALO = 5000;
    const indicador = document.querySelector('[data-vivo-estado]');
    let ultima = Date.now();
    let enCurso = false;
    let detenido = false;

    const pintarIndicador = (error = false) => {
        if (!indicador) return;
        const seg = Math.round((Date.now() - ultima) / 1000);
        indicador.querySelector('[data-vivo-texto]').textContent = error
            ? 'Sin conexión, reintentando…'
            : seg < 2 ? 'En vivo · recién actualizado' : `En vivo · hace ${seg} s`;
        indicador.querySelector('[data-vivo-punto]').classList.toggle('bg-red-500', error);
        indicador.querySelector('[data-vivo-punto]').classList.toggle('bg-emerald-500', !error);
    };

    const actualizar = async () => {
        if (enCurso || detenido || document.hidden) return;
        enCurso = true;
        try {
            const res = await fetch(location.href, { headers: { 'X-Requested-With': 'fetch' }, cache: 'no-store' });
            if (res.redirected && new URL(res.url).pathname === '/login') {
                detenido = true;
                if (indicador) indicador.querySelector('[data-vivo-texto]').textContent = 'Sesión vencida: recargá la página';
                return;
            }
            if (!res.ok) throw new Error(res.status);
            const nuevo = new DOMParser().parseFromString(await res.text(), 'text/html');

            const necesitaRecarga = [...document.querySelectorAll('[data-vivo-recargar]')]
                .some((el) => !nuevo.querySelector(`[data-vivo="${el.dataset.vivo}"]`));
            if (necesitaRecarga) {
                location.reload();
                return;
            }

            document.querySelectorAll('[data-vivo]').forEach((zona) => {
                const reemplazo = nuevo.querySelector(`[data-vivo="${zona.dataset.vivo}"]`);
                if (reemplazo && reemplazo.innerHTML !== zona.innerHTML) zona.innerHTML = reemplazo.innerHTML;
            });
            ultima = Date.now();
            pintarIndicador();
        } catch {
            pintarIndicador(true);
        } finally {
            enCurso = false;
        }
    };

    setInterval(actualizar, INTERVALO);
    setInterval(() => !detenido && pintarIndicador(), 1000);
    // Al volver a la pestaña, actualiza enseguida.
    document.addEventListener('visibilitychange', () => !document.hidden && actualizar());
}
