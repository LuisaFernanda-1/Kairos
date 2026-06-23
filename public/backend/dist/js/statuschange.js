$(document).ready(function () {
    $(document).on('change', '.toggle-class', function () {
        var $toggle    = $(this);
        var isChecked  = $toggle.prop('checked');
        var elementType = $toggle.data('type');
        var elementId   = $toggle.attr('data-id');
        var url;

        switch (elementType) {
            case 'producto':         url = 'cambioestadoproducto';        break;
            case 'cliente':          url = 'cambioestadocliente';          break;
            case 'proveedor':        url = 'cambioestadoproveedor';        break;
            case 'vendedor':         url = 'cambioestadovendedor';         break;
            case 'factura':          url = 'cambioestadofactura';          break;
            case 'compra':           url = 'cambioestadocompra';           break;
            case 'carteraproveedor': url = 'cambioestadocarteraproveedor'; break;
            case 'carteracliente':   url = 'cambioestadocarteracliente';   break;
            default: return;
        }

        $.ajax({
            type: "GET",
            dataType: "json",
            url: url,
            data: { 'estado': isChecked ? 1 : 0, 'id': elementId },
            success: function (data) {
                if (data && data.success === false) {
                    // Revertir el toggle a su estado anterior
                    $toggle.prop('checked', !isChecked);
                    if ($toggle.data('bs.toggle')) {
                        $toggle.bootstrapToggle(isChecked ? 'off' : 'on');
                    }
                    Swal.fire({
                        icon: 'warning',
                        title: 'Acción no permitida',
                        text: data.message || 'No se puede realizar este cambio.',
                        confirmButtonColor: '#cfa63b',
                        confirmButtonText: 'Entendido'
                    });
                }
            },
            error: function (xhr) {
                var resp = {};
                try { resp = JSON.parse(xhr.responseText); } catch (e) {}
                // Revertir el toggle
                $toggle.prop('checked', !isChecked);
                if ($toggle.data('bs.toggle')) {
                    $toggle.bootstrapToggle(isChecked ? 'off' : 'on');
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: resp.message || 'Ocurrió un error al cambiar el estado.',
                    confirmButtonColor: '#cfa63b',
                    confirmButtonText: 'Cerrar'
                });
            }
        });
    });
});
