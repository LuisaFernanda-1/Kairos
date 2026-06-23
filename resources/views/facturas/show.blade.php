@extends('layouts.app')

@section('title', 'Detalle de Factura')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-receipt"></i> Detalle de Factura #{{ str_pad($factura->id, 4, '0', STR_PAD_LEFT) }}</h1>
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
                </div>
            </div>
        </div>
    </div>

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
                                <span class="info-value">#{{ str_pad($factura->id, 6, '0', STR_PAD_LEFT) }}</span>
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
                                <span class="badge badge-estado {{ $factura->estado ? 'badge-pagado' : 'badge-pendiente' }}">
                                    {{ $factura->estado ? 'PAGADO' : 'PENDIENTE' }}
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
                            <thead>
                                <tr>
                                    <th class="text-center">#</th>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-right">Precio Unitario</th>
                                    <th class="text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $total = 0; @endphp
                                @foreach($factura->detallesFactura as $i => $detalle)
                                    @php
                                        $subtotal = $detalle->cantidad_producto * $detalle->precio_unitario;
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
                                    $ivaMostrado      = $factura->iva > 0 ? $factura->iva : round($subtotalMostrado * 0.19, 2);
                                    $totalMostrado    = $factura->total > 0 ? $factura->total : ($subtotalMostrado + $ivaMostrado);
                                @endphp
                                <tr style="background:#f8f9fa;">
                                    <td colspan="4" class="text-right" style="color:#6c757d;padding:.9rem 1.25rem;">
                                        <strong>Subtotal:</strong>
                                    </td>
                                    <td class="text-right" style="color:#374151;padding:.9rem 1.25rem;">
                                        <strong>${{ number_format($subtotalMostrado, 0, ',', '.') }}</strong>
                                    </td>
                                </tr>
                                <tr style="background:#f8f9fa;">
                                    <td colspan="4" class="text-right" style="color:#6c757d;padding:.9rem 1.25rem;">
                                        <strong>IVA (19%):</strong>
                                    </td>
                                    <td class="text-right" style="color:#374151;padding:.9rem 1.25rem;">
                                        <strong>${{ number_format($ivaMostrado, 0, ',', '.') }}</strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-right">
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

</div>
</div>

<style>
/* ==================== INFO FACTURA CARD ==================== */
.info-factura-card { background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); }
.info-item { display: flex; align-items: center; gap: 1rem; }
.info-item i { width: 50px; height: 50px; background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; flex-shrink: 0; }
.info-item div { display: flex; flex-direction: column; }
.info-label { font-size: 0.75rem; color: #6c757d; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
.info-value { font-size: 1.1rem; font-weight: 700; color: #2c3e50; margin-top: 0.25rem; }
.total-destacado { color: #27ae60; font-size: 1.5rem; }
.badge-estado { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.75rem; font-weight: 700; margin-top: 0.25rem; }
.badge-pagado { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); color: white; }
.badge-pendiente { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; }

/* ==================== DETAIL CARD ==================== */
.detail-card { background: white; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); overflow: hidden; height: 100%; }
.detail-card-header { background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%); padding: 1.25rem 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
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
.badge-numero { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 8px; font-weight: 700; font-size: 0.85rem; }
.cantidad-badge { background: #e9ecef; padding: 0.4rem 1rem; border-radius: 20px; font-weight: 700; color: #2c3e50; }
.table-total-footer { background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%); }
.table-total-footer td { color: white; padding: 1.25rem; font-size: 1rem; border: none; }
.total-final { font-size: 1.8rem; color: #cfa63b; }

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
