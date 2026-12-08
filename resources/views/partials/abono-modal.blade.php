{{--
    Partial: Modal de abono / pago reutilizable (estilo Kairos dorado).
    Es el único modal de abono: lo usan facturas, compras y las dos carteras.

    Variables esperadas al incluir:
        @include('partials.abono-modal', [
            'modalId'  => 'modalAbonoGlobal'|'modalAbonoCompra'|'modalAbonoFactura',
            'submitUrl'=> route(...),
            'entity'   => nombre del cliente/proveedor,
            'saldo'    => float saldo_pendiente,
            'titulo'   => 'Registrar pago' (opcional),
            'entityLabel' => 'Proveedor'|'Cliente' (opcional),
            'documento' => 'factura'|'compra' (opcional, para el texto de ayuda de la fecha),
        ])
    Al abrirlo: {modalId}Abrir(url, entidad, saldo, fechaDocumento 'Y-m-d').
--}}
@php
    $documento = $documento ?? 'factura';
    $modalId = $modalId ?? 'modalAbonoGlobal';
    $submitUrl = $submitUrl ?? '';
    $entityName = $entity ?? '';
    $saldo = (float) ($saldo ?? 0);
    $titulo = $titulo ?? 'Registrar Pago';
    $entityLabel = $entityLabel ?? 'Saldo pendiente';
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width:440px;">
        <div class="modal-content abono-modal-content">

            {{-- Header oscuro estilo Kairos --}}
            <div class="abono-modal-header">
                <div class="abono-modal-icon">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
                <div>
                    <h5 class="abono-modal-title">{{ $titulo }}</h5>
                    <p class="abono-modal-sub" id="{{ $modalId }}Entity"></p>
                </div>
                <button type="button" class="abono-modal-close" data-dismiss="modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="{{ $modalId }}Form" data-url="{{ $submitUrl }}" data-saldo="{{ $saldo }}">
                @csrf

                {{-- Saldo info --}}
                <div class="abono-saldo-bar">
                    <span class="abono-saldo-label"><i class="fas fa-exclamation-circle"></i> {{ $entityLabel }}</span>
                    <span class="abono-saldo-value" id="{{ $modalId }}Max"></span>
                </div>

                <div class="abono-modal-body">

                    {{-- Tipo de pago: Pagar todo vs Abonar otro monto --}}
                    <div class="abono-field">
                        <label class="abono-label">Tipo de pago</label>
                        <div class="abono-pago-opciones">
                            <label class="abono-pago-card abono-pago-card-selected">
                                <input type="radio" name="tipo_pago" value="todo" class="abono-radio-input" checked>
                                <span class="abono-pago-radio"><i class="fas fa-check-circle"></i></span>
                                <span class="abono-pago-txt">
                                    <strong>Pagar todo</strong>
                                    <small>Saldo pendiente completo</small>
                                </span>
                            </label>
                            <label class="abono-pago-card">
                                <input type="radio" name="tipo_pago" value="parcial" class="abono-radio-input">
                                <span class="abono-pago-radio"><i class="fas fa-adjust"></i></span>
                                <span class="abono-pago-txt">
                                    <strong>Abonar otro monto</strong>
                                    <small>Registra una cuota parcial</small>
                                </span>
                            </label>
                        </div>
                    </div>

                    {{-- Monto (visible/usable solo en modo parcial) --}}
                    <div class="abono-field {{ $modalId }}-monto-wrap" style="display:none;">
                        <label class="abono-label">Monto a abonar <span class="abono-req">*</span></label>
                        <div class="abono-input-wrap">
                            <span class="abono-prefix">$</span>
                            <input type="number" name="monto" id="{{ $modalId }}Monto"
                                   class="abono-input" step="0.01" min="0.01"
                                   max="{{ $saldo }}" placeholder="0.00">
                        </div>
                        <small class="abono-hint">Máximo: <strong id="{{ $modalId }}MontoMax"></strong></small>
                    </div>

                    {{-- Método --}}
                    <div class="abono-field">
                        <label class="abono-label">Método de pago <span class="abono-req">*</span></label>
                        <select name="metodo_pago" class="abono-select" required>
                            <option value="">Seleccionar...</option>
                            <option value="efectivo">💵 Efectivo</option>
                            <option value="transferencia">🏦 Transferencia</option>
                            <option value="cheque">📄 Cheque</option>
                            <option value="tarjeta">💳 Tarjeta</option>
                        </select>
                    </div>

                    {{-- Fecha del pago --}}
                    <div class="abono-field">
                        <label class="abono-label" for="{{ $modalId }}FechaPago">Fecha del pago <span class="abono-req">*</span></label>
                        <input type="date" name="fecha_pago" id="{{ $modalId }}FechaPago" class="abono-select"
                               value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                        <small class="abono-hint">Día en que se hizo el pago. No puede ser futura ni anterior a la {{ $documento }}.</small>
                    </div>

                    {{-- Observación --}}
                    <div class="abono-field mb-0">
                        <label class="abono-label">Observación <span style="font-weight:400;color:#9ca3af;">(opcional)</span></label>
                        <textarea name="observacion" class="abono-textarea" rows="2"
                                  placeholder="Ej: Pago cuota enero..."></textarea>
                    </div>
                </div>

                <div class="abono-modal-footer">
                    <button type="button" class="abono-btn-cancel" data-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="abono-btn-confirm">
                        <i class="fas fa-check"></i> Confirmar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.abono-modal-content { border:none; border-radius:16px; overflow:hidden; box-shadow:0 24px 64px rgba(0,0,0,.18); }
.abono-modal-header { background:#1a1d23; display:flex; align-items:center; gap:1rem; padding:1.25rem 1.5rem; position:relative; border-bottom:2px solid #cfa63b; }
.abono-modal-icon { width:40px; height:40px; border-radius:10px; background:rgba(207,166,59,.15); border:1px solid rgba(207,166,59,.3); display:flex; align-items:center; justify-content:center; color:#cfa63b; font-size:1.1rem; flex-shrink:0; }
.abono-modal-title { color:#fff; font-weight:700; font-size:.95rem; margin:0; line-height:1.2; }
.abono-modal-sub { color:#9ca3af; font-size:.8rem; margin:0; font-weight:500; min-height:1em; }
.abono-modal-close { position:absolute; right:1.25rem; top:50%; transform:translateY(-50%); background:rgba(255,255,255,.08); border:none; color:#9ca3af; width:30px; height:30px; border-radius:8px; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:all .2s; }
.abono-modal-close:hover { background:rgba(231,76,60,.2); color:#e74c3c; }
.abono-saldo-bar { background:#fffdf5; border-bottom:1px solid #fde68a; padding:.55rem 1.5rem; display:flex; justify-content:space-between; align-items:center; }
.abono-saldo-label { font-size:.73rem; font-weight:600; color:#92400e; }
.abono-saldo-label i { margin-right:.3rem; }
.abono-saldo-value { font-size:.88rem; font-weight:800; color:#b45309; }
.abono-modal-body { padding:1.35rem 1.5rem; }
.abono-field { margin-bottom:1rem; }
.abono-label { font-size:.72rem; font-weight:700; color:#374151; text-transform:uppercase; letter-spacing:.5px; display:block; margin-bottom:.35rem; }
.abono-req { color:#e74c3c; }
.abono-input-wrap { display:flex; align-items:center; border:2px solid #e9ecef; border-radius:9px; overflow:hidden; transition:border-color .2s; }
.abono-input-wrap:focus-within { border-color:#cfa63b; box-shadow:0 0 0 3px rgba(207,166,59,.1); }
.abono-prefix { background:#f8f9fa; padding:.6rem .85rem; font-weight:700; color:#6b7280; font-size:.9rem; border-right:1px solid #e9ecef; }
.abono-input { border:none; outline:none; padding:.6rem .9rem; font-size:.9rem; font-weight:600; color:#111827; flex:1; width:0; background:transparent; }
.abono-hint { display:block; margin-top:.3rem; font-size:.72rem; color:#6b7280; }
.abono-select { width:100%; padding:.62rem .9rem; border:2px solid #e9ecef; border-radius:9px; font-size:.87rem; color:#374151; font-weight:500; background:white; transition:border-color .2s; outline:none; }
.abono-select:focus { border-color:#cfa63b; box-shadow:0 0 0 3px rgba(207,166,59,.1); }
.abono-textarea { width:100%; padding:.62rem .9rem; border:2px solid #e9ecef; border-radius:9px; font-size:.85rem; color:#374151; resize:none; transition:border-color .2s; outline:none; }
.abono-textarea:focus { border-color:#cfa63b; box-shadow:0 0 0 3px rgba(207,166,59,.1); }
.abono-modal-footer { padding:.9rem 1.5rem; border-top:1px solid #f0f0f0; display:flex; gap:.6rem; justify-content:flex-end; background:#fafafa; }
.abono-btn-cancel { background:white; border:1.5px solid #e9ecef; color:#6b7280; padding:.55rem 1.2rem; border-radius:8px; font-weight:600; font-size:.85rem; cursor:pointer; transition:all .2s; }
.abono-btn-cancel:hover { border-color:#9ca3af; color:#374151; }
.abono-btn-confirm { background:linear-gradient(135deg,#cfa63b,#e0bf6b); border:none; color:white; padding:.55rem 1.4rem; border-radius:8px; font-weight:700; font-size:.85rem; cursor:pointer; transition:all .2s; display:flex; align-items:center; gap:.4rem; box-shadow:0 3px 10px rgba(207,166,59,.3); }
.abono-btn-confirm:hover { transform:translateY(-1px); box-shadow:0 5px 14px rgba(207,166,59,.4); }

/* Tipo de pago: cards seleccionables */
.abono-pago-opciones { display:flex; flex-direction:column; gap:.5rem; }
.abono-pago-card { display:flex; align-items:center; gap:.65rem; padding:.6rem .8rem; border:2px solid #e9ecef; border-radius:10px; cursor:pointer; transition:all .2s; }
.abono-pago-card:hover { border-color:#cfa63b; }
.abono-pago-card-selected { border-color:#cfa63b; background:rgba(207,166,59,.06); }
.abono-radio-input { position:absolute; opacity:0; pointer-events:none; }
.abono-pago-radio { width:24px; height:24px; border-radius:50%; background:#f1f5f9; display:flex; align-items:center; justify-content:center; color:white; font-size:.7rem; flex-shrink:0; }
.abono-pago-card-selected .abono-pago-radio { background:linear-gradient(135deg,#cfa63b,#e0bf6b); }
.abono-pago-txt { display:flex; flex-direction:column; line-height:1.2; }
.abono-pago-txt strong { font-size:.82rem; color:#111827; font-weight:700; }
.abono-pago-txt small { font-size:.72rem; color:#6b7280; }
</style>

@push('scripts')
<script>
$(function () {
    var id = '{{ $modalId }}';
    var $modal = $('#' + id);
    var $form = $('#' + id + 'Form');
    var $saldoBar = $('#' + id + 'Max');
    var $montoWrap = $('.' + id + '-monto-wrap');
    var $monto = $('#' + id + 'Monto');
    var $montoMax = $('#' + id + 'MontoMax');
    var saldo = parseFloat($form.data('saldo')) || 0;
    var $btnConfirmar = $form.find('button[type=submit]');
    // Clave única por pago: si el mismo envío llega dos veces (doble clic, reintento),
    // el servidor no registra un segundo abono.
    var claveEnvio = null;

    function nuevaClave() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
    }

    function aplicarTipo() {
        var tipo = $form.find('input[name=tipo_pago]:checked').val();
        if (tipo === 'parcial') {
            $montoWrap.slideDown(140);
            $monto.prop('disabled', false).attr('required', true).attr('max', saldo);
        } else {
            $montoWrap.slideUp(140);
            $monto.prop('disabled', true).removeAttr('required').val('');
        }
    }

    $form.on('change', 'input[name=tipo_pago]', function () {
        $form.find('.abono-pago-card').removeClass('abono-pago-card-selected');
        $(this).closest('.abono-pago-card').addClass('abono-pago-card-selected');
        aplicarTipo();
    });

    // Abrir modal
    var $fechaPago = $('#' + id + 'FechaPago');
    var hoy = $fechaPago.attr('max'); // fecha del servidor, no la del equipo del usuario

    window[id + 'Abrir'] = function (url, entity, saldoNuevo, fechaDocumento) {
        if (typeof saldoNuevo === 'number') saldo = saldoNuevo;
        // El pago no puede ser anterior al documento ni futuro.
        $fechaPago.val(hoy).attr('min', fechaDocumento || null);
        var f = new Intl.NumberFormat('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(saldo);
        $saldoBar.text('$' + f);
        $montoMax.text('$' + f);
        $monto.attr('max', saldo).val('');
        $('#' + id + 'Entity').text(entity);
        $form.attr('data-url', url).attr('data-saldo', saldo);
        $form.find('select[name=metodo_pago]').val('');
        $form.find('textarea[name=observacion]').val('');
        $form.find('input[name=tipo_pago][value=todo]').prop('checked', true).trigger('change');
        claveEnvio = nuevaClave();
        $btnConfirmar.prop('disabled', false);
        $modal.modal('show');
    };

    // Submit AJAX
    $form.on('submit', function (e) {
        e.preventDefault();
        if ($btnConfirmar.prop('disabled')) return; // ya hay un envío en curso
        var tipo = $form.find('input[name=tipo_pago]:checked').val();
        var metodo = $form.find('select[name=metodo_pago]').val();
        var observacion = $form.find('textarea[name=observacion]').val();
        if (!metodo) {
            Swal.fire({icon: 'error', title: 'Error', text: 'Debes seleccionar un método de pago.'});
            return;
        }
        var fechaPago = $fechaPago.val();
        var fechaMin = $fechaPago.attr('min');
        if (!fechaPago || fechaPago > hoy || (fechaMin && fechaPago < fechaMin)) {
            Swal.fire({icon: 'error', title: 'Error', text: 'La fecha del pago no puede ser futura ni anterior a la {{ $documento }}.'});
            return;
        }
        var data = {
            metodo_pago: metodo,
            observacion: observacion || '',
            fecha_pago: fechaPago,
            clave_envio: claveEnvio,
            _token: $('meta[name="csrf-token"]').attr('content')
        };
        if (tipo === 'parcial') {
            var m = parseFloat($monto.val());
            if (!m || isNaN(m) || m <= 0) {
                Swal.fire({icon: 'error', title: 'Error', text: 'Ingresa un monto mayor a 0.'});
                return;
            }
            if (m > saldo) {
                var fmt = new Intl.NumberFormat('es-CO', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(saldo);
                Swal.fire({icon: 'error', title: 'Error', text: 'El monto no puede ser mayor al saldo pendiente ($' + fmt + ').'});
                return;
            }
            data.monto = m;
        }
        $btnConfirmar.prop('disabled', true);
        $.ajax({
            // attr y no data(): data() guarda en caché la primera URL y enviaría el pago a otra factura.
            url: $form.attr('data-url'),
            type: 'POST',
            data: data,
            dataType: 'json', // los errores de validación llegan como JSON 422 con su mensaje

            // Si falla, se puede reintentar con la misma clave: el servidor no duplica el pago.
            complete: function () { $btnConfirmar.prop('disabled', false); },
            success: function (res) {
                $modal.modal('hide');
                if (res && res.success) {
                    Swal.fire({icon: 'success', title: 'Pago registrado', text: res.message})
                        .then(function () { location.reload(); });
                } else {
                    Swal.fire({icon: 'error', title: 'Error', text: (res && res.message) || 'No se pudo registrar el pago.'});
                }
            },
            error: function (xhr) {
                var m = 'Ocurrió un error al registrar el pago.';
                try { var r = JSON.parse(xhr.responseText); if (r.message) m = r.message; } catch (ex) {}
                Swal.fire({icon: 'error', title: 'Error', text: m});
            }
        });
    });
});
</script>
@endpush
