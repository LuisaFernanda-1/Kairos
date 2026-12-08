{{-- Comportamiento del formulario de filtros (#form-filtros) de los listados paginados:
     no envía parámetros vacíos, valida los rangos de fecha y filtra al cambiar selects y fechas. --}}
<script>
(function () {
    var $form = $('#form-filtros');
    if (!$form.length) return;

    function rangosValidos() {
        var ok = true;
        $form.find('input[type="date"][data-hasta]').each(function () {
            var hasta = this.value, desde = $form.find('[name="' + this.dataset.hasta + '"]').val();
            if (desde && hasta && desde > hasta) ok = false;
        });
        if (!ok) {
            Swal.fire({ icon: 'warning', title: 'Rango de fechas inválido', text: 'La fecha inicial no puede ser mayor que la final.' });
        }
        return ok;
    }

    $form.on('submit', function (e) {
        if (!rangosValidos()) { e.preventDefault(); return; }
        $form.find('input, select').each(function () {
            if (!this.value || (this.type === 'checkbox' && !this.checked)) this.disabled = true;
        });
    });
    // Al volver con "Atrás" el navegador restaura la página: se reactivan los campos.
    $(window).on('pageshow', function () { $form.find(':disabled').prop('disabled', false); });

    $form.find('select, input[type="date"], input[type="checkbox"]').on('change', function () {
        if (rangosValidos()) $form.trigger('submit');
    });
})();
</script>
