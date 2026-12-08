document.addEventListener('DOMContentLoaded', function () {
    // Inicializar Select2
    $('.select2').select2({
        language: {
            noResults: function() { return 'Sin resultados'; },
            searching: function() { return 'Buscando...'; }
        }
    });

    // Variables globales
    let detalles = [];
    const detallesBody = document.getElementById('detalles-body');
    const totalGeneralElement = document.getElementById('total-general');

    // Selectores
    const selectProveedor = document.getElementById('select-proveedor');
    const selectProducto = document.getElementById('select-producto');
    const inputCantidad = document.getElementById('cantidad');
    const inputPrecio = document.getElementById('precio-unitario');
    const inputSubtotal = document.getElementById('subtotal');
    const btnAgregar = document.getElementById('btn-agregar-detalle');
    const formCompra = document.getElementById('form-compra');

    // Habilitar/deshabilitar botón nuevo producto según proveedor
    $(selectProveedor).on('change', function () {
        const proveedorId = $(this).val();
        const btnNuevo = document.getElementById('btn-nuevo-producto');
        if (btnNuevo) btnNuevo.disabled = !proveedorId;
    });

    // Modal nuevo producto
    const btnNuevoProducto = document.getElementById('btn-nuevo-producto');
    const btnGuardarNP    = document.getElementById('np-btn-guardar');

    if (btnNuevoProducto) {
        btnNuevoProducto.addEventListener('click', function () {
            document.getElementById('np-nombre').value     = '';
            document.getElementById('np-pv1').value        = '';
            document.getElementById('np-pv2').value        = '';
            document.getElementById('np-pv3').value        = '';
            document.getElementById('np-stock-min').value  = '0';
            document.getElementById('np-cantidad').value   = '1';
            document.getElementById('np-error').style.display = 'none';
            $('#modalNuevoProducto').modal('show');
        });
    }

    if (btnGuardarNP) {
        btnGuardarNP.addEventListener('click', function () {
            const nombre    = document.getElementById('np-nombre').value.trim();
            const pv1       = document.getElementById('np-pv1').value;
            const pv2       = document.getElementById('np-pv2').value;
            const pv3       = document.getElementById('np-pv3').value;
            const stockMin  = document.getElementById('np-stock-min').value;
            const cantidadInicial = document.getElementById('np-cantidad').value;
            const errorBox  = document.getElementById('np-error');
            const proveedorId = $(selectProveedor).val();

            if (!nombre || !pv1 || !cantidadInicial || parseInt(cantidadInicial) < 1) {
                errorBox.textContent = 'El nombre, el precio de venta 1 y la cantidad a ingresar son obligatorios.';
                errorBox.style.display = 'block';
                return;
            }

            btnGuardarNP.disabled = true;
            btnGuardarNP.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';

            $.ajax({
                url: '/productos/quick-store',
                method: 'POST',
                data: {
                    _token: document.querySelector('meta[name="csrf-token"]').content,
                    nombre:        nombre,
                    precio_venta1: pv1,
                    precio_venta2: pv2 || null,
                    precio_venta3: pv3 || null,
                    stockMinimo:   stockMin,
                    cantidad_inicial: cantidadInicial,
                    proveedor_id:  proveedorId,
                },
                success: function (producto) {
                    // Agregar al select y seleccionarlo
                    const option = new Option(producto.nombre, producto.id, true, true);
                    $(option).attr('data-precio', 0);
                    $(selectProducto).append(option).trigger('change');
                    inputPrecio.value = '';
                    inputCantidad.value = cantidadInicial;
                    calcularSubtotal();
                    $('#modalNuevoProducto').modal('hide');
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'Error al crear el producto.';
                    errorBox.textContent = msg;
                    errorBox.style.display = 'block';
                },
                complete: function () {
                    btnGuardarNP.disabled = false;
                    btnGuardarNP.innerHTML = '<i class="fas fa-save"></i> Guardar producto';
                }
            });
        });
    }

    // Cargar productos cuando se selecciona un proveedor
    $(selectProveedor).on('change', function () {
        const proveedorId = $(this).val();

        if (!proveedorId) {
            $(selectProducto).empty().append('<option value="">Seleccione proveedor primero</option>');
            $(selectProducto).prop('disabled', true).trigger('change');
            return;
        }

        // AJAX para obtener productos del proveedor
        $.ajax({
            url: `/compras/productos-por-proveedor/${proveedorId}`,
            method: 'GET',
            success: function(response) {
                $(selectProducto).empty().append('<option value="">Seleccione producto</option>');

                response.forEach(function(producto) {
                    $(selectProducto).append(
                        `<option value="${producto.id}" data-precio="${producto.precio_compra}">${producto.nombre}</option>`
                    );
                });

                $(selectProducto).prop('disabled', false).trigger('change');
            },
            error: function(xhr) {
                console.error('Error al cargar productos:', xhr.responseText);
                alert('Error al cargar productos del proveedor');
            }
        });
    });

    // Cargar precio al seleccionar producto
    $(selectProducto).on('change', function () {
        const selectedOption = $(this).find('option:selected');
        const precio = selectedOption.data('precio') || 0;
        inputPrecio.value = precio;
        calcularSubtotal();
    });

    // Calcular subtotal (bruto) al cambiar cantidad o precio
    inputCantidad.addEventListener('input', calcularSubtotal);
    inputPrecio.addEventListener('input', calcularSubtotal);

    function calcularSubtotal() {
        const cantidad = parseFloat(inputCantidad.value) || 0;
        const precio = parseFloat(inputPrecio.value) || 0;
        inputSubtotal.value = (cantidad * precio).toFixed(2);
    }

    // ── Estado de edición de línea ──
    let editIndex = null;

    function resetFormProducto() {
        $(selectProducto).val(null).trigger('change');
        inputCantidad.value = '1';
        inputPrecio.value = '';
        inputSubtotal.value = '';
        editIndex = null;
        btnAgregar.innerHTML = '<i class="fas fa-plus"></i> Agregar';
        btnAgregar.classList.remove('btn-editar-mode');
        detallesBody.querySelectorAll('.fila-editando').forEach(function (r) { r.classList.remove('fila-editando'); });
    }

    // ── Cálculos (espejo exacto de Compra::desglosarLinea/desglosarCompra, IVA INCLUIDO) ──
    function round2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }

    function calcularLinea(detalle) {
        const cantidad = parseFloat(detalle.cantidad) || 0;
        const precio = parseFloat(detalle.precio_unitario) || 0;
        const tipo = (detalle.descuento_tipo || '').trim() || null;
        const valor = detalle.descuento_valor !== '' && detalle.descuento_valor !== null && detalle.descuento_valor !== undefined
            ? parseFloat(detalle.descuento_valor) : null;
        const tasa = detalle.iva_tasa !== '' && detalle.iva_tasa !== null && detalle.iva_tasa !== undefined
            ? parseFloat(detalle.iva_tasa) : 0.19;

        const bruto = round2(cantidad * precio); // ya incluye IVA

        let descuento = 0;
        if (tipo === 'porcentaje') descuento = round2(bruto * valor / 100);
        else if (tipo === 'fijo') descuento = round2(valor);
        descuento = Math.max(0, descuento);

        const total = round2(Math.max(0, bruto - descuento)); // con IVA incluido, descontado
        const base = round2(total / (1 + tasa));              // base gravable = total / (1 + tasa)
        const iva = round2(total - base);                     // iva = total - base

        return { bruto, descuento, total, base, iva, tasa };
    }

    // variable global de desglose para el submit
    let desglose = null;

    function recalcularTotales() {
        // 1) totales por línea tras descuento de línea (con IVA incluido)
        const lineas = detalles.map(d => calcularLinea(d));
        const subtotalBruto = round2(lineas.reduce((s, l) => s + l.total, 0));

        // 2) descuento general sobre el total agregado (con IVA incluido)
        const genTipo = (document.getElementById('descuento-general-tipo').value || '').trim() || null;
        let genValor = document.getElementById('descuento-general-valor').value;
        genValor = (genValor !== '' && genValor !== null && genValor !== undefined) ? parseFloat(genValor) : null;

        let descuentoGeneral = 0;
        if (genTipo === 'porcentaje' && genValor != null) descuentoGeneral = round2(subtotalBruto * genValor / 100);
        else if (genTipo === 'fijo' && genValor != null) descuentoGeneral = round2(genValor);
        descuentoGeneral = Math.max(0, Math.min(descuentoGeneral, subtotalBruto));

        // 3) reparto proporcional del descuento general + recálculo base/iva (match backend)
        const n = lineas.length;
        let acumDescuento = 0;
        let baseTotal = 0;
        let ivaTotal = 0;
        let descAplicado = 0;

        lineas.forEach((linea, i) => {
            let descLineaGeneral = 0;
            if (subtotalBruto > 0 && descuentoGeneral > 0) {
                if (i === n - 1) {
                    descLineaGeneral = round2(descuentoGeneral - acumDescuento);
                } else {
                    descLineaGeneral = round2(linea.total / subtotalBruto * descuentoGeneral);
                    acumDescuento = round2(acumDescuento + descLineaGeneral);
                }
            }
            linea.total = round2(Math.max(0, linea.total - descLineaGeneral));
            linea.base = round2(linea.total / (1 + linea.tasa));
            linea.iva = round2(linea.total - linea.base);

            baseTotal = round2(baseTotal + linea.base);
            ivaTotal = round2(ivaTotal + linea.iva);
            descAplicado = round2(descAplicado + linea.descuento + descLineaGeneral);
        });

        const total = round2(subtotalBruto - descuentoGeneral);

        desglose = { subtotalBruto, descuentoGeneral, descAplicado, baseTotal, ivaTotal, total };

        // 4) refrescar subtotales de línea en pantalla (base gravable de la línea)
        detallesBody.querySelectorAll('.linea-subtotal').forEach(function (el) {
            const idx = parseInt(el.getAttribute('data-index'), 10);
            if (!isNaN(idx) && lineas[idx]) el.textContent = fmt(lineas[idx].base);
        });

        // 5) refrescar resumen
        document.getElementById('sn-subtotal-bruto').textContent = fmt(subtotalBruto);
        document.getElementById('sn-descuento').textContent = '-' + fmt(descAplicado);
        document.getElementById('sn-base').textContent = fmt(baseTotal);
        document.getElementById('sn-iva').textContent = fmt(ivaTotal);
        totalGeneralElement.textContent = fmt(total);
    }

    function fmt(n) {
        return (n === undefined || n === null || isNaN(n)) ? '0,00' : n.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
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
            // actualizar línea existente
            detalles[editIndex].cantidad = cantidad;
            detalles[editIndex].precio_unitario = precio;
            resetFormProducto();
        } else {
            // verificar si el producto ya está en los detalles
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
                    descuento_valor: '',
                    iva_tasa: 0.19
                });
            }
            resetFormProducto();
        }

        actualizarTablaDetalles();
        recalcularTotales();
    });

    // ── Editar línea ──
    detallesBody.addEventListener('click', function (e) {
        const editarBtn = e.target.closest('.btn-editar-detalle');
        const eliminarBtn = e.target.closest('.btn-eliminar-detalle');

        if (editarBtn) {
            const index = parseInt(editarBtn.getAttribute('data-index'), 10);
            const detalle = detalles[index];
            if (!detalle) return;

            editIndex = index;
            // resaltar la fila que se está editando
            detallesBody.querySelectorAll('.fila-editando').forEach(function (r) { r.classList.remove('fila-editando'); });
            const filaEditada = editarBtn.closest('tr');
            if (filaEditada) filaEditada.classList.add('fila-editando');
            // cargar valores en el formulario superior
            const opt = $(selectProducto).find('option[value="' + detalle.producto_id + '"]');
            if (opt.length) $(selectProducto).val(detalle.producto_id).trigger('change');
            inputCantidad.value = detalle.cantidad;
            inputPrecio.value = detalle.precio_unitario;
            calcularSubtotal();
            btnAgregar.innerHTML = '<i class="fas fa-save"></i> Actualizar';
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
            emptyRow.id = 'fila-vacia';
            emptyRow.innerHTML = `
                <td colspan="7" class="text-center py-4 empty-row">
                    <i class="fas fa-shopping-basket"></i>
                    <p>No hay productos agregados</p>
                    <small>Seleccione un proveedor y agregue productos</small>
                </td>`;
            detallesBody.appendChild(emptyRow);
            document.getElementById('sn-subtotal-bruto').textContent = '0,00';
            document.getElementById('sn-descuento').textContent = '-0,00';
            document.getElementById('sn-base').textContent = '0,00';
            document.getElementById('sn-iva').textContent = '0,00';
            totalGeneralElement.textContent = '0,00';
            return;
        }

        detalles.forEach((detalle, index) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><span class="row-num">${index + 1}</span></td>
                <td>${detalle.producto_nombre}</td>
                <td>${detalle.cantidad}</td>
                <td>${fmt(parseFloat(detalle.precio_unitario))}</td>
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
                <td><span class="linea-subtotal" data-index="${index}">0,00</span></td>
                <td>
                    <button type="button" class="btn-row-accion btn-editar-detalle" data-index="${index}" title="Editar línea">
                        <i class="fas fa-pen"></i> Editar
                    </button>
                    <button type="button" class="btn-row-accion btn-eliminar-fila btn-eliminar-detalle" data-index="${index}" title="Eliminar línea">
                        <i class="fas fa-trash"></i> Eliminar
                    </button>
                </td>
            `;
            detallesBody.appendChild(row);
        });
    }

    // ── Enviar formulario ──
    formCompra.addEventListener('submit', function (e) {
        e.preventDefault();

        if (detalles.length === 0) {
            alert('Debe agregar al menos un detalle a la compra');
            return;
        }

        // Forzar recálculo final
        recalcularTotales();

        // Inputs hidden por línea
        detalles.forEach((detalle, index) => {
            const campos = [
                ['producto_id', detalle.producto_id],
                ['cantidad', detalle.cantidad],
                ['precio_unitario', detalle.precio_unitario],
                ['descuento_tipo', detalle.descuento_tipo || ''],
                ['descuento_valor', detalle.descuento_valor || ''],
                ['iva_tasa', detalle.iva_tasa !== undefined && detalle.iva_tasa !== '' ? detalle.iva_tasa : 0.19]
            ];
            campos.forEach(c => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `detalles[${index}][${c[0]}]`;
                input.value = c[1];
                formCompra.appendChild(input);
            });
        });

        // Descuento general
        const appendHidden = (name, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            formCompra.appendChild(input);
        };
        appendHidden('descuento_general_tipo', document.getElementById('descuento-general-tipo').value);
        appendHidden('descuento_general_valor', document.getElementById('descuento-general-valor').value);

        // Total (debe coincidir con el desglose del backend)
        appendHidden('total', desglose ? desglose.total : 0);

        // proveedor_id y fecha
        appendHidden('proveedor_id', document.getElementById('select-proveedor').value);
        appendHidden('fecha_compra', document.getElementById('fecha').value);

        // Enviar formulario
        this.submit();
    });
});
