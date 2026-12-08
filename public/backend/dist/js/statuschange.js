/*
 * Interruptores de estado (.toggle-class).
 *
 * Cada interruptor declara a dónde enviar el cambio, generado por Laravel:
 *   data-url="{{ route('cambioestadoX') }}"  data-id="{{ $registro->id }}"
 * Por defecto envía estado 1 (encendido) / 0 (apagado). Si un endpoint espera otros
 * valores, se indican con data-value-on / data-value-off (no con data-on / data-off,
 * que bootstrap-toggle usa como textos del botón).
 */
$(document).ready(function () {
    function revertir($toggle, isChecked) {
        var toggle = $toggle.data('bs.toggle');
        if (toggle) {
            // Silencioso: no dispara otro 'change' (y por tanto otra petición).
            isChecked ? toggle.off(true) : toggle.on(true);
        } else {
            $toggle.prop('checked', !isChecked);
        }
    }

    function avisar(icon, title, text, boton) {
        Swal.fire({
            icon: icon,
            title: title,
            text: text,
            confirmButtonColor: '#cfa63b',
            confirmButtonText: boton
        });
    }

    $(document).on('change', '.toggle-class', function () {
        var $toggle   = $(this);
        var isChecked = $toggle.prop('checked');
        var url       = this.dataset.url;

        if (!url) {
            console.warn('Interruptor de estado sin data-url:', this);
            revertir($toggle, isChecked);
            return;
        }

        var valorOn  = this.dataset.valueOn  !== undefined ? this.dataset.valueOn  : 1;
        var valorOff = this.dataset.valueOff !== undefined ? this.dataset.valueOff : 0;

        $.ajax({
            type: 'POST',
            url: url,
            dataType: 'json',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            data: { estado: isChecked ? valorOn : valorOff, id: this.dataset.id },
            success: function (data) {
                if (data && data.success === false) {
                    revertir($toggle, isChecked);
                    avisar('warning', 'Acción no permitida', data.message || 'No se puede realizar este cambio.', 'Entendido');
                }
            },
            error: function (xhr) {
                var resp = xhr.responseJSON || {};
                revertir($toggle, isChecked);

                // 422: regla de negocio o validación rechazada por el servidor.
                if (xhr.status === 422) {
                    avisar('warning', 'Acción no permitida', resp.message || 'No se puede realizar este cambio.', 'Entendido');
                } else if (xhr.status === 419) {
                    avisar('error', 'Sesión expirada', 'Recargue la página e intente de nuevo.', 'Cerrar');
                } else {
                    avisar('error', 'Error', resp.message || 'Ocurrió un error al cambiar el estado.', 'Cerrar');
                }
            }
        });
    });
});
