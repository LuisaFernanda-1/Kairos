document.addEventListener('DOMContentLoaded', function () {
    $('.select2').select2({
        language: {
            noResults: function() { return 'Sin resultados'; },
            searching: function() { return 'Buscando...'; }
        }
    });

    let detalles = [];
    const detallesBody = document.getElementById('detalles-body');
    const totalGeneralElement = document.getElementById('total-general');

    const selectProducto = document.getElementById('select-producto');
    const selectTipoPrecio = document.getElementById('tipo-precio');
    const inputCantidad = document.getElementById('cantidad');
    const inputPrecio = document.getElementById('precio-unitario');
    const inputSubtotal = document.getElementById('subtotal');
    const btnAgregar = document.getElementById('btn-agregar-detalle');
    const formFactura = document.getElementById('form-factura');

    // Función para formatear a pesos colombianos
    function formatearPesos(valor) {
        return '$' + valor.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    // Actualizar precio al cambiar producto o tipo de precio
    $(selectProducto).on('change', actualizarPrecio);
    $(selectTipoPrecio).on('change', actualizarPrecio);

    function actualizarPrecio() {
        const tipoPrecio = selectTipoPrecio.value;
        const selectedOption = $(selectProducto).find('option:selected');

        let precio = 0;
        switch (tipoPrecio) {
            case 'precio1':
                precio = selectedOption.data('precio1') || 0;
                break;
            case 'precio2':
                precio = selectedOption.data('precio2') || 0;
                break;
            case 'precio3':
                precio = selectedOption.data('precio3') || 0;
                break;
        }

        inputPrecio.value = precio;
        calcularSubtotal();
    }

    inputCantidad.addEventListener('input', calcularSubtotal);

    function calcularSubtotal() {
        const cantidad = parseFloat(inputCantidad.value) || 0;
        const precio = parseFloat(inputPrecio.value) || 0;
        const subtotal = cantidad * precio;
        inputSubtotal.value = subtotal.toFixed(2);
    }

    btnAgregar.addEventListener('click', function () {
        const productoId = selectProducto.value;
        const productoTexto = selectProducto.options[selectProducto.selectedIndex].text;
        const cantidad = parseFloat(inputCantidad.value);
        const precio = parseFloat(inputPrecio.value);
        const subtotal = parseFloat(inputSubtotal.value);

        if (!productoId || !cantidad || isNaN(cantidad) || cantidad <= 0) {
            alert('Por favor complete todos los campos del detalle correctamente');
            return;
        }

        const detalle = {
            producto_id: productoId,
            producto_nombre: productoTexto,
            cantidad: cantidad,
            precio_unitario: precio,
            subtotal: subtotal
        };

        detalles.push(detalle);
        actualizarTablaDetalles();

        $(selectProducto).val(null).trigger('change');
        inputCantidad.value = '1';
        inputPrecio.value = '';
        inputSubtotal.value = '';
    });

    function actualizarTablaDetalles() {
        detallesBody.innerHTML = '';
        let totalGeneral = 0;

        detalles.forEach((detalle, index) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${detalle.producto_nombre}</td>
                <td>${detalle.cantidad}</td>
                <td>${formatearPesos(detalle.precio_unitario)}</td>
                <td>${formatearPesos(detalle.subtotal)}</td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm btn-eliminar-detalle" data-index="${index}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            detallesBody.appendChild(row);
            totalGeneral += detalle.subtotal;
        });

        const iva = totalGeneral * 0.19;
        const totalConIva = totalGeneral + iva;

        const subtotalEl = document.getElementById('subtotal-general');
        const ivaEl = document.getElementById('iva-general');
        if (subtotalEl) subtotalEl.textContent = formatearPesos(totalGeneral);
        if (ivaEl) ivaEl.textContent = formatearPesos(iva);
        totalGeneralElement.textContent = formatearPesos(totalConIva);

        document.querySelectorAll('.btn-eliminar-detalle').forEach(btn => {
            btn.addEventListener('click', function () {
                const index = parseInt(this.getAttribute('data-index'));
                detalles.splice(index, 1);
                actualizarTablaDetalles();
            });
        });
    }

    formFactura.addEventListener('submit', function (e) {
        e.preventDefault();

        if (detalles.length === 0) {
            alert('Debe agregar al menos un detalle a la factura');
            return;
        }

        detalles.forEach((detalle, index) => {
            const inputDetalle = document.createElement('input');
            inputDetalle.type = 'hidden';
            inputDetalle.name = `detalles[${index}][producto_id]`;
            inputDetalle.value = detalle.producto_id;
            formFactura.appendChild(inputDetalle);

            const inputCantidad = document.createElement('input');
            inputCantidad.type = 'hidden';
            inputCantidad.name = `detalles[${index}][cantidad]`;
            inputCantidad.value = detalle.cantidad;
            formFactura.appendChild(inputCantidad);

            const inputPrecio = document.createElement('input');
            inputPrecio.type = 'hidden';
            inputPrecio.name = `detalles[${index}][precio_unitario]`;
            inputPrecio.value = detalle.precio_unitario;
            formFactura.appendChild(inputPrecio);
        });

        // Limpiar y convertir el total visual para enviarlo como número
        const totalLimpio = totalGeneralElement.textContent.replace(/\./g, '').replace('$', '');
        const inputTotal = document.createElement('input');
        inputTotal.type = 'hidden';
        inputTotal.name = 'total';
        inputTotal.value = parseFloat(totalLimpio);
        formFactura.appendChild(inputTotal);

        const inputEstado = document.createElement('input');
        inputEstado.type = 'hidden';
        inputEstado.name = 'estado';
        inputEstado.value = 'Activo';
        formFactura.appendChild(inputEstado);

        const clienteId = document.getElementById('select-cliente').value;
        const inputClienteId = document.createElement('input');
        inputClienteId.type = 'hidden';
        inputClienteId.name = 'cliente_id';
        inputClienteId.value = clienteId;
        formFactura.appendChild(inputClienteId);

        const fecha = document.getElementById('fecha').value;
        const inputFecha = document.createElement('input');
        inputFecha.type = 'hidden';
        inputFecha.name = 'fecha';
        inputFecha.value = fecha;
        formFactura.appendChild(inputFecha);

        this.submit();
    });
});
