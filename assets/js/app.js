/**
 * JavaScript general del sistema (sin librerías).
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Menú responsive (celulares)
    const toggle = document.getElementById('menuToggle');
    if (toggle) {
        toggle.addEventListener('click', () => document.getElementById('menu').classList.toggle('abierto'));
    }

    // 2. Confirmación antes de eliminar/anular: <form data-confirmar="mensaje">
    document.querySelectorAll('form[data-confirmar]').forEach(form => {
        form.addEventListener('submit', ev => {
            if (!confirm(form.dataset.confirmar)) ev.preventDefault();
        });
    });

    // 3. Buscador instantáneo en tablas: <input class="buscador" data-tabla="idTabla">
    document.querySelectorAll('.buscador').forEach(input => {
        input.addEventListener('input', () => {
            const texto = input.value.toLowerCase();
            document.querySelectorAll('#' + input.dataset.tabla + ' tbody tr').forEach(fila => {
                fila.style.display = fila.textContent.toLowerCase().includes(texto) ? '' : 'none';
            });
        });
    });

    // 4. Validación en el navegador: <form data-validar> (el servidor vuelve a validar)
    document.querySelectorAll('form[data-validar], #formLogin').forEach(form => {
        form.addEventListener('submit', ev => {
            let valido = true;
            form.querySelectorAll('[required]').forEach(campo => {
                const vacio = campo.value.trim() === '';
                campo.classList.toggle('campo-error', vacio);
                if (vacio) valido = false;
            });
            if (!valido) {
                ev.preventDefault();
                alert('Completa los campos obligatorios marcados en rojo.');
            }
        });
    });

    // 5. Las alertas desaparecen solas después de 5 segundos
    document.querySelectorAll('.alerta').forEach(a => setTimeout(() => a.classList.add('ocultar'), 5000));
});
