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
