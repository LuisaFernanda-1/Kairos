document.addEventListener('DOMContentLoaded', function () {
    $('.select2').select2({
        language: {
            noResults: function() { return 'Sin resultados'; },
            searching: function() { return 'Buscando...'; }
        }
    });

    // Tarifa de la configuración (kairos.iva_tarifa). Esto es solo la vista previa: el
    // desglose definitivo (IVA por línea y ajuste al peso) lo calcula el servidor.
    const IVA_RATE = (window.KAIROS_IVA_TARIFA || 19) / 100;

    let detalles = [];
    let editIndex = null;
    const detallesBody = document.getElementById('detalles-body');
    const totalGeneralElement = document.getElementById('total-general');

    const selectProducto = document.getElementById('select-producto');
    const selectTipoPrecio = document.getElementById('tipo-precio');
    const inputCantidad = document.getElementById('cantidad');
    const inputPrecio = document.getElementById('precio-unitario');
    const inputSubtotal = document.getElementById('subtotal');
    const btnAgregar = document.getElementById('btn-agregar-detalle');
    const formFactura = document.getElementById('form-factura');

    function round2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }

    function fmt(n) {
        return (n === undefined || n === null || isNaN(n)) ? '0,00' : n.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // ── Espejo exacto de Factura::desglosarLinea/desglosarFactura (IVA incluido) ──
    function calcularLinea(detalle) {
        const cantidad = parseFloat(detalle.cantidad) || 0;
        const precio = parseFloat(detalle.precio_unitario) || 0;
        const tipo = (detalle.descuento_tipo || '').trim() || null;
        const valor = detalle.descuento_valor !== '' && detalle.descuento_valor !== null && detalle.descuento_valor !== undefined
            ? parseFloat(detalle.descuento_valor) : null;

        const bruto = round2(cantidad * precio); // ya incluye IVA

        let descuento = 0;
        if (tipo === 'porcentaje' && valor != null && valor > 0) descuento = round2(bruto * valor / 100);
        else if (tipo === 'fijo' && valor != null && valor > 0) descuento = round2(valor);
        descuento = Math.max(0, descuento);

        const total = round2(Math.max(0, bruto - descuento)); // con IVA incluido, descontado
        const base = round2(total / (1 + IVA_RATE));
        const iva = round2(total - base);

        return { bruto, descuento, total, base, iva };
    }

    let desglose = null;

    function recalcularTotales() {
        const lineas = detalles.map(calcularLinea);
        const totalBruto = round2(lineas.reduce((s, l) => s + l.total, 0));

        const genTipo = (document.getElementById('descuento-general-tipo').value || '').trim() || null;
        let genValor = document.getElementById('descuento-general-valor').value;
        genValor = (genValor !== '' && genValor !== null && genValor !== undefined) ? parseFloat(genValor) : null;

        let descuentoGeneral = 0;
        if (genTipo === 'porcentaje' && genValor != null && genValor > 0) descuentoGeneral = round2(totalBruto * genValor / 100);
        else if (genTipo === 'fijo' && genValor != null && genValor > 0) descuentoGeneral = round2(genValor);
        descuentoGeneral = Math.max(0, Math.min(descuentoGeneral, totalBruto));

        const total = round2(totalBruto - descuentoGeneral);
        const base = round2(Math.max(0, total) / (1 + IVA_RATE));
        const iva = round2(Math.max(0, total) - base);

        const descDeLinea = round2(lineas.reduce((s, l) => s + l.descuento, 0));
        const descAplicado = round2(descDeLinea + descuentoGeneral);

        desglose = { totalBruto, descuentoGeneral, descAplicado, base, iva, total };

        // refrescar desglose por línea (base gravable de la línea)
        detallesBody.querySelectorAll('.linea-subtotal').forEach(function (el) {
            const idx = parseInt(el.getAttribute('data-index'), 10);
            if (!isNaN(idx) && lineas[idx]) el.textContent = fmt(lineas[idx].base);
        });

        // refrescar resumen
        if (document.getElementById('sn-subtotal-bruto')) document.getElementById('sn-subtotal-bruto').textContent = fmt(totalBruto);
        if (document.getElementById('sn-descuento')) document.getElementById('sn-descuento').textContent = '-' + fmt(descAplicado);
        if (document.getElementById('sn-base')) document.getElementById('sn-base').textContent = fmt(base);
        if (document.getElementById('sn-iva')) document.getElementById('sn-iva').textContent = fmt(iva);
        totalGeneralElement.textContent = fmt(total);
    }

    $(selectProducto).on('change', actualizarPrecio);
    $(selectTipoPrecio).on('change', actualizarPrecio);

    function actualizarPrecio() {
        const tipoPrecio = selectTipoPrecio.value;
        const selectedOption = $(selectProducto).find('option:selected');

        let precio = 0;
        switch (tipoPrecio) {
            case 'precio1': precio = selectedOption.data('precio1') || 0; break;
            case 'precio2': precio = selectedOption.data('precio2') || 0; break;
            case 'precio3': precio = selectedOption.data('precio3') || 0; break;
        }

        inputPrecio.value = precio;
        calcularSubtotal();
    }

    inputCantidad.addEventListener('input', calcularSubtotal);
    inputPrecio.addEventListener('input', calcularSubtotal);

    function calcularSubtotal() {
        const cantidad = parseFloat(inputCantidad.value) || 0;
        const precio = parseFloat(inputPrecio.value) || 0;
        inputSubtotal.value = (cantidad * precio).toFixed(2);
    }

    function resetFormProducto() {
        $(selectProducto).val(null).trigger('change');
        inputCantidad.value = '1';
        inputPrecio.value = '';
        inputSubtotal.value = '';
        editIndex = null;
        btnAgregar.innerHTML = '<i class="fas fa-plus"></i>';
        btnAgregar.classList.remove('btn-editar-mode');
        detallesBody.querySelectorAll('.fila-editando').forEach(function (r) { r.classList.remove('fila-editando'); });
    }

    // ── Agregar / actualizar detalle ──
    btnAgregar.addEventListener('click', function () {
        const productoId = selectProducto.value;
        const productoTexto = selectProducto.options[selectProducto.selectedIndex]
            ? selectProducto.options[selectProducto.selectedIndex].text : '';
        const cantidad = parseFloat(inputCantidad.value);
        const precio = parseFloat(inputPrecio.value);

        if (!productoId || !cantidad || isNaN(cantidad) || cantidad <= 0 || isNaN(precio) || precio < 0 || productoTexto === '') {
            alert('Por favor complete todos los campos del detalle correctamente');
            return;
        }

        if (!Number.isInteger(cantidad)) {
            alert('La cantidad debe ser un número entero (sin decimales).');
            return;
        }

        if (editIndex !== null) {
            detalles[editIndex].cantidad = cantidad;
            detalles[editIndex].precio_unitario = precio;
            resetFormProducto();
        } else {
            const productoExistente = detalles.find(d => d.producto_id == productoId);
            if (productoExistente) {
                if (!confirm('Este producto ya está en la lista. ¿Desea actualizar la cantidad agregando la nueva?')) {
                    return;
                }
                productoExistente.cantidad += cantidad;
                productoExistente.precio_unitario = precio;
            } else {
                detalles.push({
                    producto_id: productoId,
                    producto_nombre: productoTexto,
                    cantidad: cantidad,
                    precio_unitario: precio,
                    descuento_tipo: '',
                    descuento_valor: ''
                });
            }
            resetFormProducto();
        }

        actualizarTablaDetalles();
        recalcularTotales();
    });

    // ── Editar / eliminar línea ──
    detallesBody.addEventListener('click', function (e) {
        const editarBtn = e.target.closest('.btn-editar-detalle');
        const eliminarBtn = e.target.closest('.btn-eliminar-detalle');

        if (editarBtn) {
            const index = parseInt(editarBtn.getAttribute('data-index'), 10);
            const detalle = detalles[index];
            if (!detalle) return;

            editIndex = index;
            detallesBody.querySelectorAll('.fila-editando').forEach(function (r) { r.classList.remove('fila-editando'); });
            const fila = editarBtn.closest('tr');
            if (fila) fila.classList.add('fila-editando');

            const opt = $(selectProducto).find('option[value="' + detalle.producto_id + '"]');
            if (opt.length) $(selectProducto).val(detalle.producto_id).trigger('change');
            inputCantidad.value = detalle.cantidad;
            inputPrecio.value = detalle.precio_unitario;
            calcularSubtotal();
            btnAgregar.innerHTML = '<i class="fas fa-save"></i>';
            btnAgregar.title = 'Actualizar línea';
            btnAgregar.classList.add('btn-editar-mode');
            btnAgregar.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        if (eliminarBtn) {
            const index = parseInt(eliminarBtn.getAttribute('data-index'), 10);
            detalles.splice(index, 1);
            if (editIndex === index) resetFormProducto();
            else if (editIndex !== null && editIndex > index) editIndex -= 1;
            actualizarTablaDetalles();
            recalcularTotales();
            return;
        }
    });

    // ── Descuento por línea (delegación, conserva foco) ──
    detallesBody.addEventListener('input', function (e) {
        const el = e.target;
        if (!el.classList.contains('desc-linea-tipo') && !el.classList.contains('desc-linea-valor')) return;
        const index = parseInt(el.getAttribute('data-index'), 10);
        if (isNaN(index) || !detalles[index]) return;

        if (el.classList.contains('desc-linea-tipo')) detalles[index].descuento_tipo = el.value;
        if (el.classList.contains('desc-linea-valor')) detalles[index].descuento_valor = el.value;

        recalcularTotales();
    });

    // ── Descuento general ──
    ['descuento-general-tipo', 'descuento-general-valor'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', recalcularTotales);
    });

    // ── Render de la tabla de detalles ──
    function actualizarTablaDetalles() {
        detallesBody.innerHTML = '';

        if (detalles.length === 0) {
            const emptyRow = document.createElement('tr');
            emptyRow.className = 'empty-row';
            emptyRow.innerHTML = `
                <td colspan="6" class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                    <p class="text-muted mb-0">No hay productos agregados</p>
                    <small class="text-muted">Seleccione un producto y haga clic en agregar</small>
                </td>`;
            detallesBody.appendChild(emptyRow);
            if (document.getElementById('sn-subtotal-bruto')) document.getElementById('sn-subtotal-bruto').textContent = '0,00';
            if (document.getElementById('sn-descuento')) document.getElementById('sn-descuento').textContent = '-0,00';
            if (document.getElementById('sn-base')) document.getElementById('sn-base').textContent = '0,00';
            if (document.getElementById('sn-iva')) document.getElementById('sn-iva').textContent = '0,00';
            totalGeneralElement.textContent = '0,00';
            return;
        }

        detalles.forEach((detalle, index) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><span class="row-num">${index + 1}</span></td>
                <td>${detalle.producto_nombre}</td>
                <td class="text-center">${detalle.cantidad}</td>
                <td class="text-right">${fmt(parseFloat(detalle.precio_unitario))}</td>
                <td>
                    <div class="desc-linea-controls">
                        <select class="desc-linea-tipo" data-index="${index}">
                            <option value="">—</option>
                            <option value="porcentaje" ${detalle.descuento_tipo === 'porcentaje' ? 'selected' : ''}>%</option>
                            <option value="fijo" ${detalle.descuento_tipo === 'fijo' ? 'selected' : ''}>$</option>
                        </select>
                        <input type="number" class="desc-linea-valor" data-index="${index}"
                               min="0" step="0.01" value="${detalle.descuento_valor || ''}"
                               placeholder="0.00">
                    </div>
                </td>
                <td class="text-right"><span class="linea-subtotal" data-index="${index}">0,00</span></td>
                <td class="text-center">
                    <button type="button" class="btn-row-accion btn-editar-detalle" data-index="${index}" title="Editar línea">
                        <i class="fas fa-pen"></i>
                    </button>
                    <button type="button" class="btn-row-accion btn-eliminar-fila btn-eliminar-detalle" data-index="${index}" title="Eliminar línea">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            detallesBody.appendChild(row);
        });
    }

    // ── Enviar formulario ──
    formFactura.addEventListener('submit', function (e) {
        e.preventDefault();

        if (detalles.length === 0) {
            alert('Debe agregar al menos un detalle a la factura');
            return;
        }

        recalcularTotales();

        const appendHidden = (name, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            formFactura.appendChild(input);
        };

        detalles.forEach((detalle, index) => {
            const campos = [
                ['producto_id', detalle.producto_id],
                ['cantidad', detalle.cantidad],
                ['precio_unitario', detalle.precio_unitario],
                ['descuento_tipo', detalle.descuento_tipo || ''],
                ['descuento_valor', detalle.descuento_valor || '']
            ];
            campos.forEach(([name, value]) => appendHidden(`detalles[${index}][${name}]`, value));
        });

        appendHidden('descuento_general_tipo', document.getElementById('descuento-general-tipo').value);
        appendHidden('descuento_general_valor', document.getElementById('descuento-general-valor').value);
        appendHidden('total', desglose ? desglose.total : 0);
        appendHidden('estado', 'Activo');
        appendHidden('cliente_id', document.getElementById('select-cliente').value);
        appendHidden('fecha', document.getElementById('fecha').value);

        this.submit();
    });
});
