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
