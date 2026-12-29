/**
 * Manejo de líneas dinámicas para "Nueva venta" y "Entradas de inventario".
 * Requiere la constante global PRODUCTOS (la genera PHP con json_encode).
 * data-modo="venta"   -> precio fijo, no permite vender más que el stock
 * data-modo="entrada" -> el costo es editable
 */
(() => {
    const form  = document.getElementById('formLineas');
    const tbody = document.querySelector('#tablaLineas tbody');
    const modo  = form.dataset.modo;
    const q = n => 'Q ' + n.toLocaleString('es-GT', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function opciones() {
        return '<option value="">-- Selecciona --</option>' +
            PRODUCTOS.map(p => `<option value="${p.id}">${p.codigo} - ${p.nombre}</option>`).join('');
    }

    function agregarLinea() {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="producto_id[]" required>${opciones()}</select></td>
            <td class="disp">-</td>
            <td>${modo === 'entrada'
                ? '<input type="number" name="costo[]" step="0.01" min="0.01" class="costo" required>'
                : '<span class="precio">-</span>'}</td>
            <td><input type="number" name="cantidad[]" min="1" value="1" class="cantidad" required></td>
            <td class="subtotal">Q 0.00</td>
            <td><button type="button" class="btn btn-sm btn-peligro quitar">✕</button></td>`;
        tbody.appendChild(tr);
    }

    function recalcular() {
        let total = 0;
        tbody.querySelectorAll('tr').forEach(tr => {
            const prod = PRODUCTOS.find(p => p.id == tr.querySelector('select').value);
            const cantInput = tr.querySelector('.cantidad');
            const cant = parseInt(cantInput.value) || 0;
            let precio = 0;
            if (prod) {
                tr.querySelector('.disp').textContent = prod.stock;
                if (modo === 'venta') {
                    precio = parseFloat(prod.precio);
                    tr.querySelector('.precio').textContent = q(precio);
                    cantInput.max = prod.stock;               // no vender más de lo disponible
                    cantInput.classList.toggle('campo-error', cant > prod.stock);
                } else {
                    const costo = tr.querySelector('.costo');
                    if (costo.value === '') costo.value = parseFloat(prod.precio).toFixed(2);
                    precio = parseFloat(costo.value) || 0;
                }
            }
            const sub = precio * cant;
            tr.querySelector('.subtotal').textContent = q(sub);
            total += sub;
        });
        document.getElementById('granTotal').textContent = q(total);
    }

    document.getElementById('agregarLinea').addEventListener('click', () => { agregarLinea(); recalcular(); });
    tbody.addEventListener('change', recalcular);
    tbody.addEventListener('input', recalcular);
    tbody.addEventListener('click', ev => {
        if (ev.target.classList.contains('quitar')) { ev.target.closest('tr').remove(); recalcular(); }
    });
    form.addEventListener('submit', ev => {
        if (!tbody.querySelector('tr')) { ev.preventDefault(); alert('Agrega al menos un producto.'); return; }
        if (form.querySelector('.campo-error')) { ev.preventDefault(); alert('Hay cantidades mayores al stock disponible.'); }
    });

    agregarLinea();
    recalcular();
})();
