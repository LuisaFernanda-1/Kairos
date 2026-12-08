@extends('layouts.app')

@section('title', 'Detalle de Factura')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-file-invoice-dollar"></i> Detalle de Factura {{ $factura->numero_formateado }}</h1>
                <p class="page-subtitle">Información completa de la factura</p>
            </div>
            <div class="col-md-4 text-right">
                <div class="header-actions">
                    <a href="{{ route('facturas.index') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i>
                        <span>Volver</span>
                    </a>
                    <a href="{{ route('facturas.pdf', $factura->id) }}" class="btn-primary-custom" target="_blank">
                        <i class="fas fa-file-pdf"></i>
                        <span>Ver PDF</span>
                    </a>
                    @if($factura->puedeAnularse() && auth()->user()->esAdmin())
                    <button type="button" class="btn-anular-header" onclick="anularFacturaShow()">
                        <i class="fas fa-ban"></i>
                        <span>Anular</span>
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    @if($factura->puedeAnularse() && auth()->user()->esAdmin())
    <form id="anular-form-show" action="{{ route('facturas.anular', $factura->id) }}" method="POST" style="display:none;">
        @csrf
        <input type="hidden" name="motivo" id="anular-motivo-show" value="">
    </form>
    @endif

    @if($factura->anulada)
    <div class="alert alert-secondary d-flex align-items-start" style="gap:.6rem;border-left:4px solid #6b7280;">
        <i class="fas fa-ban mt-1"></i>
        <div>
            <strong>Factura anulada</strong>
            el {{ optional($factura->fecha_anulacion)->format('d/m/Y h:i A') }}
            por {{ $factura->anuladaPor->name ?? '—' }}.
            <div><small>Motivo: {{ $factura->motivo_anulacion }}</small></div>
        </div>
    </div>
    @endif

    {{-- Información de Factura --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="info-factura-card">
                <div class="row">
                    <div class="col-md-3">
                        <div class="info-item">
                            <i class="fas fa-hashtag"></i>
                            <div>
                                <span class="info-label">Número de Factura</span>
                                <span class="info-value">{{ $factura->numero_formateado }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-item">
                            <i class="fas fa-calendar"></i>
                            <div>
                                <span class="info-label">Fecha de Emisión</span>
                                <span class="info-value">{{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-item">
                            <i class="fas fa-info-circle"></i>
                            <div>
                                <span class="info-label">Estado</span>
                                @php $estadoTexto = $factura->anulada ? 'Anulada' : ($factura->carteraCliente ? $factura->carteraCliente->estadoTexto() : ($factura->estado ? 'Pagado' : 'Pendiente')); @endphp
                                <span class="badge badge-estado badge-estado-{{ strtolower($estadoTexto) }}">
                                    @if($estadoTexto === 'Pagado') <i class="fas fa-check-circle"></i>
                                    @elseif($estadoTexto === 'Parcial') <i class="fas fa-adjust"></i>
                                    @elseif($estadoTexto === 'Anulada') <i class="fas fa-ban"></i>
                                    @else <i class="fas fa-clock"></i>
                                    @endif
                                    {{ strtoupper($estadoTexto) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-item">
                            <i class="fas fa-dollar-sign"></i>
                            <div>
                                <span class="info-label">Total</span>
                                <span class="info-value total-destacado">${{ number_format($factura->total, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Datos del Cliente --}}
        <div class="col-md-6 mb-4">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-user"></i>
                    <h4>Datos del Cliente</h4>
                </div>
                <div class="detail-card-body">
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-user-circle"></i>
                            Nombre Completo:
                        </span>
                        <span class="detail-value">{{ $factura->cliente->nombre ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-id-card"></i>
                            NIT/Documento:
                        </span>
                        <span class="detail-value">{{ $factura->cliente->nit ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-map-marker-alt"></i>
                            Dirección:
                        </span>
                        <span class="detail-value">{{ $factura->cliente->direccion ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-phone"></i>
                            Teléfono:
                        </span>
                        <span class="detail-value">{{ $factura->cliente->telefono ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-envelope"></i>
                            Correo Electrónico:
                        </span>
                        <span class="detail-value">{{ $factura->cliente->correo_electronico ?? 'N/A' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Datos del Vendedor --}}
        <div class="col-md-6 mb-4">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-user-tie"></i>
                    <h4>Datos del Vendedor</h4>
                </div>
                <div class="detail-card-body">
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-user-circle"></i>
                            Nombre Completo:
                        </span>
                        <span class="detail-value">{{ $factura->vendedor->nombre ?? 'No asignado' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-phone"></i>
                            Teléfono:
                        </span>
                        <span class="detail-value">{{ $factura->vendedor->telefono ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-envelope"></i>
                            Correo Electrónico:
                        </span>
                        <span class="detail-value">{{ $factura->vendedor->correo_electronico ?? 'N/A' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Observaciones --}}
    @if($factura->observaciones)
    <div class="row mb-4">
        <div class="col-12">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-sticky-note"></i>
                    <h4>Observaciones</h4>
                </div>
                <div class="detail-card-body">
                    <div class="observaciones-box">
                        <i class="fas fa-quote-left"></i>
                        <p>{{ $factura->observaciones }}</p>
                        <i class="fas fa-quote-right"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Detalles de Productos --}}
    <div class="row">
        <div class="col-12">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-list-alt"></i>
                    <h4>Detalle de Productos</h4>
                </div>
                <div class="detail-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-productos m-0">
                            @php
                                // Total de cada línea = lo guardado en detalle (ya con descuentos de línea y general).
                                $lineas = $factura->detallesFactura->map(function ($d) {
                                    $bruto = $d->cantidad_producto * $d->precio_unitario;
                                    $neto = $d->subtotal !== null ? (float) $d->subtotal : $bruto;

                                    return ['detalle' => $d, 'neto' => $neto, 'descuento' => max(0, round($bruto - $neto, 2))];
                                });
                                $hayDescuentos = $lineas->sum('descuento') > 0;
                                $colsAntesTotal = $hayDescuentos ? 5 : 4;
                            @endphp
                            <thead>
                                <tr>
                                    <th class="text-center">#</th>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-right">Precio Unitario</th>
                                    @if($hayDescuentos)
                                    <th class="text-right">Descuento</th>
                                    @endif
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $total = 0; @endphp
                                @foreach($lineas as $i => $linea)
                                    @php
                                        $detalle = $linea['detalle'];
                                        $subtotal = $linea['neto'];
                                        $total += $subtotal;
                                    @endphp
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge badge-numero">{{ $i + 1 }}</span>
                                        </td>
                                        <td>
                                            <strong>{{ $detalle->producto->nombre }}</strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="cantidad-badge">{{ $detalle->cantidad_producto }}</span>
                                        </td>
                                        <td class="text-right">
                                            ${{ number_format($detalle->precio_unitario, 0, ',', '.') }}
                                        </td>
                                        @if($hayDescuentos)
                                        <td class="text-right linea-descuento">
                                            @if($linea['descuento'] > 0)-${{ number_format($linea['descuento'], 0, ',', '.') }}@else — @endif
                                        </td>
                                        @endif
                                        <td class="text-right">
                                            <strong class="text-success">
                                                ${{ number_format($subtotal, 0, ',', '.') }}
                                            </strong>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-total-footer">
                                @php
                                    $subtotalMostrado = $factura->subtotal > 0 ? $factura->subtotal : $total;
                                    $ivaMostrado      = $factura->iva > 0 ? $factura->iva : round($subtotalMostrado * $factura->tarifaIva() / 100, 2);
                                    $totalMostrado    = $factura->total > 0 ? $factura->total : ($subtotalMostrado + $ivaMostrado);
                                @endphp
                                <tr style="background:#f8f9fa;">
                                    <td colspan="{{ $colsAntesTotal }}" class="text-right" style="color:#6c757d;padding:.9rem 1.25rem;">
                                        <strong>Subtotal:</strong>
                                    </td>
                                    <td class="text-right" style="color:#374151;padding:.9rem 1.25rem;">
                                        <strong>${{ number_format($subtotalMostrado, 0, ',', '.') }}</strong>
                                    </td>
                                </tr>
                                <tr style="background:#f8f9fa;">
                                    <td colspan="{{ $colsAntesTotal }}" class="text-right" style="color:#6c757d;padding:.9rem 1.25rem;">
                                        <strong>IVA ({{ \App\Support\Iva::etiqueta($factura->tarifaIva()) }}):</strong>
                                    </td>
                                    <td class="text-right" style="color:#374151;padding:.9rem 1.25rem;">
                                        <strong>${{ number_format($ivaMostrado, 0, ',', '.') }}</strong>
                                    </td>
                                </tr>
                                @if((float) $factura->redondeo != 0)
                                <tr style="background:#f8f9fa;">
                                    <td colspan="{{ $colsAntesTotal }}" class="text-right" style="color:#6c757d;padding:.9rem 1.25rem;">
                                        <strong>Ajuste al peso:</strong>
                                    </td>
                                    <td class="text-right" style="color:#374151;padding:.9rem 1.25rem;">
                                        <strong>{{ $factura->redondeo < 0 ? '-' : '' }}${{ number_format(abs((float) $factura->redondeo), 2, ',', '.') }}</strong>
                                    </td>
                                </tr>
                                @endif
                                <tr>
                                    <td colspan="{{ $colsAntesTotal }}" class="text-right">
                                        <strong>TOTAL FACTURA:</strong>
                                    </td>
                                    <td class="text-right">
                                        <strong class="total-final">
                                            ${{ number_format($totalMostrado, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Estado de Pago / Cartera --}}
    @if($factura->carteraCliente)
    <div class="row mt-4">
        <div class="col-12">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-hand-holding-usd"></i>
                    <h4>Estado de Pago</h4>
                    <a href="{{ route('carteraClientes.show', $factura->carteraCliente->id) }}"
                       class="ml-auto btn-link-cartera"
                       target="_blank">
                        <i class="fas fa-external-link-alt"></i> Ver cartera
                    </a>
                </div>
                <div class="detail-card-body">
                    <div class="row">
                        <div class="col-md-3 col-6 mb-3">
                            <div class="pago-kpi">
                                <span class="pago-kpi-label">Monto total</span>
                                <span class="pago-kpi-value">${{ number_format($factura->carteraCliente->monto_total, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="pago-kpi">
                                <span class="pago-kpi-label">Total abonado</span>
                                <span class="pago-kpi-value pago-kpi-verde">${{ number_format($factura->carteraCliente->totalAbonado(), 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="pago-kpi">
                                <span class="pago-kpi-label">Saldo pendiente</span>
                                <span class="pago-kpi-value {{ $factura->carteraCliente->saldo_pendiente > 0 ? 'saldo-positivo' : 'saldo-cero' }}">${{ number_format($factura->carteraCliente->saldo_pendiente, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="pago-kpi">
                                <span class="pago-kpi-label">Abonos</span>
                                <span class="pago-kpi-value">{{ $factura->carteraCliente->abonos->count() }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

</div>
</div>

<style>
/* ==================== INFO FACTURA CARD ==================== */
.info-factura-card { background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); }
.info-item { display: flex; align-items: center; gap: 1rem; }
.info-item > i { width: 50px; height: 50px; background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; flex-shrink: 0; }
.info-item div { display: flex; flex-direction: column; }
.info-label { font-size: 0.75rem; color: #6c757d; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
.info-value { font-size: 1.1rem; font-weight: 700; color: #2c3e50; margin-top: 0.25rem; }
.total-destacado { color: #27ae60; font-size: 1.5rem; }
.badge-estado { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.75rem; font-weight: 700; margin-top: 0.25rem; display:inline-flex; align-items:center; gap:.4rem; }
.badge-estado-pagado { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); color: white; }
.badge-estado-parcial { background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); color: white; }
.badge-estado-pendiente { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; }
.badge-estado-anulada { background: linear-gradient(135deg, #9ca3af 0%, #6b7280 100%); color: white; }

/* ==================== DETAIL CARD ==================== */
.detail-card { background: white; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); overflow: hidden; height: 100%; }
.detail-card-header { background: #1a1d23; padding: 1.25rem 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
.detail-card-header i { color: #cfa63b; font-size: 1.3rem; }
.detail-card-header h4 { color: white; font-size: 1.1rem; font-weight: 700; margin: 0; }
.detail-card-body { padding: 1.5rem; }
.detail-item { display: flex; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid #f0f0f0; }
.detail-item:last-child { border-bottom: none; }
.detail-label { font-weight: 600; color: #6c757d; font-size: 0.9rem; display: flex; align-items: center; gap: 0.5rem; }
.detail-label i { color: #cfa63b; font-size: 0.85rem; }
.detail-value { font-weight: 600; color: #2c3e50; font-size: 0.9rem; text-align: right; }

/* ==================== OBSERVACIONES ==================== */
.observaciones-box { background: #fff3cd; border-left: 4px solid #cfa63b; padding: 1.5rem; border-radius: 8px; position: relative; }
.observaciones-box i { color: #cfa63b; font-size: 1.5rem; }
.observaciones-box .fa-quote-left { position: absolute; top: 10px; left: 15px; opacity: 0.3; }
.observaciones-box .fa-quote-right { position: absolute; bottom: 10px; right: 15px; opacity: 0.3; }
.observaciones-box p { margin: 0.5rem 2rem; font-size: 1rem; color: #2c3e50; line-height: 1.6; font-style: italic; }

/* ==================== TABLA PRODUCTOS ==================== */
.table-productos { border-collapse: separate; border-spacing: 0; }
.table-productos thead { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); }
.table-productos thead th { font-weight: 700; color: #2c3e50; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; padding: 1rem; border-bottom: 2px solid #dee2e6; }
.table-productos tbody td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f0f0f0; }
.table-productos tbody tr:hover { background: #f8f9fa; }
.badge-numero { background: #1a1d23; color: #cfa63b; padding: 0.4rem 0.8rem; border-radius: 8px; font-weight: 700; font-size: 0.85rem; }
.cantidad-badge { background: #e9ecef; padding: 0.4rem 1rem; border-radius: 20px; font-weight: 700; color: #2c3e50; }
.table-total-footer { background: #1a1d23; }
.table-total-footer td { color: white; padding: 1.25rem; font-size: 1rem; border: none; }
.total-final { font-size: 1.8rem; color: #cfa63b; }
.linea-descuento { color: #dc2626; font-weight: 600; }

/* ==================== DETALLE PAGO ==================== */
.btn-link-cartera { display:inline-flex; align-items:center; gap:.35rem; background:rgba(207,166,59,.1); color:#b8942e; border:1px solid rgba(207,166,59,.3); padding:.35rem .8rem; border-radius:8px; font-size:.78rem; font-weight:700; text-decoration:none; transition:all .2s; }
.btn-link-cartera:hover { background:#cfa63b; color:white; text-decoration:none; }
.pago-kpi { background:#f8fafc; border:1px solid #f0f0f0; border-radius:12px; padding:1.1rem 1.25rem; height:100%; display:flex; flex-direction:column; gap:.3rem; }
.pago-kpi-label { font-size:.72rem; font-weight:700; color:#6c757d; text-transform:uppercase; letter-spacing:.5px; }
.pago-kpi-value { font-size:1.15rem; font-weight:700; color:#2c3e50; }
.pago-kpi-verde { color:#27ae60 !important; }
.pago-kpi-rojo { color:#e74c3c !important; }

/* ==================== RESPONSIVE ==================== */
@media (max-width: 768px) {
    .info-factura-card { padding: 1.5rem 1rem; }
    .info-item { flex-direction: column; text-align: center; margin-bottom: 1rem; }
    .detail-item { flex-direction: column; text-align: left; }
    .detail-value { text-align: left; margin-top: 0.5rem; }
}

@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.detail-card, .info-factura-card { animation: fadeIn 0.5s ease-out; }
</style>
@endsection

@push('scripts')
<script>
function anularFacturaShow() {
    Swal.fire({
        title: '¿Anular factura {{ $factura->numero_formateado }}?',
        html:
            '<p style="font-size:.88rem;color:#6b7280;margin:0 0 .6rem;">El stock vuelve al inventario y la cartera queda cerrada. La factura se conserva con su número como anulada. Esta acción es permanente.</p>' +
            '<input id="swal-motivo-show" class="swal2-input" placeholder="Motivo de anulación (obligatorio)" style="width:100%">',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-ban"></i> Anular',
        cancelButtonText: 'Cancelar',
        preConfirm: function () {
            var v = document.getElementById('swal-motivo-show').value.trim();
            if (v.length < 3) {
                Swal.showValidationMessage('Debes indicar un motivo (mínimo 3 caracteres).');
                return false;
            }
            document.getElementById('anular-motivo-show').value = v;
        }
    }).then(function (r) {
        if (r.isConfirmed) {
            document.getElementById('anular-form-show').submit();
        }
    });
}
</script>
@endpush
