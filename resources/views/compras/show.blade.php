@extends('layouts.app')

@section('title', 'Detalle de Compra')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-shopping-cart"></i> Detalle de Compra {{ $compra->numero_formateado }}</h1>
                <p class="page-subtitle">Información completa de la orden de compra</p>
            </div>
            <div class="col-md-4 text-right">
                <div class="header-actions">
                    <a href="{{ route('compras.index') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i>
                        <span>Volver</span>
                    </a>
                    <a href="{{ route('compras.pdf', $compra->id) }}" class="btn-primary-custom" target="_blank">
                        <i class="fas fa-file-pdf"></i>
                        <span>Ver PDF</span>
                    </a>
                    @if($compra->puedeAnularse() && auth()->user()->esAdmin())
                    <button type="button" class="btn-anular-header" onclick="modalAnularCompraAbrirShow()">
                        <i class="fas fa-ban"></i>
                        <span>Anular</span>
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    @if($compra->puedeAnularse() && auth()->user()->esAdmin())
    <form id="anular-form-show" action="{{ route('compras.anular', $compra->id) }}" method="POST" style="display:none;">
        @csrf
        <input type="hidden" name="motivo" id="anular-motivo-show" value="">
    </form>
    @endif

    {{-- Resumen de la compra --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="info-card">
                <div class="row">
                    <div class="col-md-3">
                        <div class="info-item">
                            <i class="fas fa-hashtag"></i>
                            <div>
                                <span class="info-label">Número de Compra</span>
                                <span class="info-value">{{ $compra->numero_formateado }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-item">
                            <i class="fas fa-calendar"></i>
                            <div>
                                <span class="info-label">Fecha de Compra</span>
                                <span class="info-value">{{ \Carbon\Carbon::parse($compra->fecha_compra)->format('d/m/Y') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-item">
                            <i class="fas fa-info-circle"></i>
                            <div>
                                <span class="info-label">Estado</span>
                                @php $estadoTexto = $compra->anulada ? 'Anulada' : ($compra->carteraProveedor ? $compra->carteraProveedor->estadoTexto() : ($compra->estado ? 'Pagado' : 'Pendiente')); @endphp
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
                                <span class="info-label">Total Compra</span>
                                <span class="info-value total-destacado">${{ number_format($compra->total_compra, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Datos del Proveedor --}}
        <div class="col-md-6 mb-4">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-truck"></i>
                    <h4>Datos del Proveedor</h4>
                </div>
                <div class="detail-card-body">
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-building"></i> Empresa:</span>
                        <span class="detail-value">{{ $compra->proveedor->nombre ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-id-card"></i> NIT:</span>
                        <span class="detail-value">{{ $compra->proveedor->nit ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-phone"></i> Teléfono:</span>
                        <span class="detail-value">{{ $compra->proveedor->telefono ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-envelope"></i> Correo:</span>
                        <span class="detail-value">{{ $compra->proveedor->correo_electronico ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-map-marker-alt"></i> Dirección:</span>
                        <span class="detail-value">{{ $compra->proveedor->direccion ?? 'N/A' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Estado de Cartera --}}
        <div class="col-md-6 mb-4">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-wallet"></i>
                    <h4>Estado de Pago</h4>
                </div>
                <div class="detail-card-body">
                    @if($compra->carteraProveedor)
                        <div class="detail-item">
                            <span class="detail-label"><i class="fas fa-money-bill-wave"></i> Monto Total:</span>
                            <span class="detail-value">${{ number_format($compra->carteraProveedor->monto_total, 0, ',', '.') }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label"><i class="fas fa-hand-holding-usd"></i> Total Abonado:</span>
                            <span class="detail-value" style="color:#27ae60;font-weight:700;">
                                ${{ number_format($compra->carteraProveedor->totalAbonado(), 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label"><i class="fas fa-hourglass-half"></i> Saldo Pendiente:</span>
                            <span class="detail-value {{ $compra->carteraProveedor->saldo_pendiente > 0 ? 'saldo-positivo' : 'saldo-cero' }}" style="font-weight:700;">
                                ${{ number_format($compra->carteraProveedor->saldo_pendiente, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label"><i class="fas fa-check-circle"></i> Estado:</span>
                            <span class="detail-value">
                                @php $ce = $compra->carteraProveedor->estadoTexto(); @endphp
                                <span class="badge badge-estado badge-estado-{{ strtolower($ce) }}">
                                    @if($ce === 'Pagado') <i class="fas fa-check-circle"></i>
                                    @elseif($ce === 'Parcial') <i class="fas fa-adjust"></i>
                                    @elseif($ce === 'Anulada') <i class="fas fa-ban"></i>
                                    @else <i class="fas fa-clock"></i>
                                    @endif
                                    {{ strtoupper($ce) }}
                                </span>
                            </span>
                        </div>
                        @if($compra->carteraProveedor->anulada)
                        <div class="detail-item">
                            <span class="detail-label"><i class="fas fa-ban"></i> Anulada el:</span>
                            <span class="detail-value">{{ optional($compra->fecha_anulacion)->format('d/m/Y H:i') ?? '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label"><i class="fas fa-sticky-note"></i> Motivo:</span>
                            <span class="detail-value">{{ $compra->motivo_anulacion ?? '—' }}</span>
                        </div>
                        @endif
                        <div class="detail-item">
                            <span class="detail-label"><i class="fas fa-external-link-alt"></i> Ver cartera:</span>
                            <span class="detail-value">
                                <a href="{{ route('carteraProveedores.show', $compra->carteraProveedor->id) }}"
                                   class="btn-link-cartera" target="_blank">
                                    <i class="fas fa-wallet"></i> Detalle de cartera
                                </a>
                            </span>
                        </div>
                    @else
                        <div class="detail-item">
                            <span class="text-muted"><i class="fas fa-info-circle"></i> Sin registro de cartera</span>
                        </div>
                    @endif
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-user"></i> Registrado por:</span>
                        <span class="detail-value">{{ $compra->usuario->name ?? 'Sistema' }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-clock"></i> Fecha Registro:</span>
                        <span class="detail-value">{{ $compra->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla de productos --}}
    <div class="row">
        <div class="col-12">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-list-alt"></i>
                    <h4>Detalle de Productos</h4>
                </div>
                <div class="detail-card-body p-0">
                    <div class="table-responsive">
                        @php
                            // Compras con desglose (base_gravable/iva_linea): el total de la línea ya trae
                            // los descuentos de línea y general. Las antiguas solo tienen el bruto.
                            $lineas = $compra->detallesCompra->map(function ($d) {
                                $bruto = $d->cantidad * $d->precio_unitario;
                                $neto = $d->base_gravable !== null
                                    ? round((float) $d->base_gravable + (float) $d->iva_linea, 2)
                                    : $bruto;

                                return ['detalle' => $d, 'neto' => $neto, 'descuento' => max(0, round($bruto - $neto, 2))];
                            });
                            $hayDescuentos = $lineas->sum('descuento') > 0;
                            $colsAntesTotal = $hayDescuentos ? 5 : 4;
                            $conDesglose = $compra->subtotal_base !== null;
                        @endphp
                        <table class="table table-productos m-0">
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
                                @foreach($lineas as $i => $linea)
                                    @php $detalle = $linea['detalle']; @endphp
                                    <tr>
                                        <td class="text-center"><span class="badge-numero">{{ $i + 1 }}</span></td>
                                        <td><strong>{{ $detalle->producto->nombre ?? 'N/A' }}</strong></td>
                                        <td class="text-center"><span class="cantidad-badge">{{ $detalle->cantidad }}</span></td>
                                        <td class="text-right">${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                                        @if($hayDescuentos)
                                        <td class="text-right linea-descuento">
                                            @if($linea['descuento'] > 0)-${{ number_format($linea['descuento'], 0, ',', '.') }}@else — @endif
                                        </td>
                                        @endif
                                        <td class="text-right"><strong class="text-success">${{ number_format($linea['neto'], 0, ',', '.') }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-total-footer">
                                @if($conDesglose)
                                <tr class="fila-desglose">
                                    <td colspan="{{ $colsAntesTotal }}" class="text-right"><strong>Subtotal (base gravable):</strong></td>
                                    <td class="text-right"><strong>${{ number_format($compra->subtotal_base, 0, ',', '.') }}</strong></td>
                                </tr>
                                <tr class="fila-desglose">
                                    <td colspan="{{ $colsAntesTotal }}" class="text-right"><strong>IVA:</strong></td>
                                    <td class="text-right"><strong>${{ number_format($compra->iva_total, 0, ',', '.') }}</strong></td>
                                </tr>
                                @if((float) $compra->redondeo != 0)
                                <tr class="fila-desglose">
                                    <td colspan="{{ $colsAntesTotal }}" class="text-right"><strong>Ajuste al peso:</strong></td>
                                    <td class="text-right"><strong>{{ $compra->redondeo < 0 ? '-' : '' }}${{ number_format(abs((float) $compra->redondeo), 2, ',', '.') }}</strong></td>
                                </tr>
                                @endif
                                @endif
                                <tr>
                                    <td colspan="{{ $colsAntesTotal }}" class="text-right"><strong>TOTAL COMPRA:</strong></td>
                                    <td class="text-right">
                                        <strong class="total-final">${{ number_format($compra->total_compra, 0, ',', '.') }}</strong>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<style>
.info-card { background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); }
.info-item { display: flex; align-items: center; gap: 1rem; }
.info-item > i { width: 50px; height: 50px; background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; flex-shrink: 0; }
.info-item div { display: flex; flex-direction: column; }
.info-label { font-size: 0.75rem; color: #6c757d; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
.info-value { font-size: 1.1rem; font-weight: 700; color: #2c3e50; margin-top: 0.25rem; }
.total-destacado { color: #27ae60; font-size: 1.5rem; }
.badge-estado { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.75rem; font-weight: 700; margin-top: 0.25rem; display: inline-flex; align-items: center; gap: .4rem; }
.badge-estado-pagado { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); color: white; padding: .3rem .75rem; }
.badge-estado-parcial { background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); color: white; padding: .3rem .75rem; }
.badge-estado-pendiente { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; padding: .3rem .75rem; }
.badge-estado-anulada { background: linear-gradient(135deg, #9ca3af 0%, #6b7280 100%); color: white; padding: .3rem .75rem; }
.btn-link-cartera { display:inline-flex; align-items:center; gap:.35rem; background:rgba(207,166,59,.1); color:#b8942e; border:1px solid rgba(207,166,59,.3); padding:.35rem .8rem; border-radius:8px; font-size:.78rem; font-weight:700; text-decoration:none; transition:all .2s; }
.btn-link-cartera:hover { background:#cfa63b; color:white; text-decoration:none; }
.detail-card { background: white; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); overflow: hidden; height: 100%; }
.detail-card-header { background: #1a1d23; padding: 1.25rem 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
.detail-card-header i { color: #cfa63b; font-size: 1.3rem; }
.detail-card-header h4 { color: white; font-size: 1.1rem; font-weight: 700; margin: 0; }
.detail-card-body { padding: 1.5rem; }
.detail-item { display: flex; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid #f0f0f0; }
.detail-item:last-child { border-bottom: none; }
.detail-label { font-weight: 600; color: #6c757d; font-size: 0.9rem; display: flex; align-items: center; gap: 0.5rem; }
.detail-label i { color: #cfa63b; font-size: 0.85rem; }
.detail-value { font-weight: 600; color: #2c3e50; font-size: 0.9rem; text-align: right; max-width: 60%; }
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
.table-total-footer .fila-desglose td { background: #f8f9fa; color: #374151; padding: .9rem 1.25rem; font-size: .9rem; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.detail-card, .info-card { animation: fadeIn 0.5s ease-out; }
@media (max-width: 768px) { .info-card { padding: 1.5rem 1rem; } .info-item { flex-direction: column; text-align: center; margin-bottom: 1rem; } .detail-item { flex-direction: column; text-align: left; } .detail-value { text-align: left; margin-top: 0.5rem; max-width: 100%; } }
</style>
@endsection

@push('scripts')
<script>
function modalAnularCompraAbrirShow() {
    var id = {{ $compra->id }};
    Swal.fire({
        title: '¿Anular compra #' + String(id).padStart(4, '0') + '?',
        html:
            '<p style="font-size:.88rem;color:#6b7280;margin:0 0 .6rem;">Se revertirá el stock de todos los productos y la cartera quedará cerrada. Esta acción es permanente.</p>' +
            '<input id="swal-motivo-show" class="swal2-input" placeholder="Motivo de anulación (obligatorio)" style="width:100%">',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-ban"></i> Anular',
        cancelButtonText: 'Cancelar',
        preConfirm: function() {
            var v = document.getElementById('swal-motivo-show').value.trim();
            if (v.length < 3) {
                Swal.showValidationMessage('Debes indicar un motivo (mínimo 3 caracteres).');
                return false;
            }
            document.getElementById('anular-motivo-show').value = v;
        }
    }).then(result => {
        if (result.isConfirmed) {
            document.getElementById('anular-form-show').submit();
        }
    });
}
</script>
@endpush
