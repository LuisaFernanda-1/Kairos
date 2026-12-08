@extends('layouts.app')

@section('title', 'Movimientos de Stock')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-history"></i>
                    Historial de Movimientos de Stock
                </h1>
                <p class="page-subtitle">Registro completo de entradas y salidas del inventario</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ route('home') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">

            {{-- Filtros --}}
            <div class="data-card mb-4" style="padding:1.25rem 1.5rem;border-radius:14px;">
                <form method="GET" action="{{ route('movimientos.index') }}" class="row align-items-end">
                    <div class="col-md-3 mb-3">
                        <label class="filter-label">Producto</label>
                        <select name="producto_id" class="form-control form-control-sm">
                            <option value="">Todos los productos</option>
                            @foreach($productos as $p)
                                <option value="{{ $p->id }}" {{ request('producto_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="filter-label">Tipo</label>
                        <select name="tipo" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="entrada" {{ request('tipo') == 'entrada' ? 'selected' : '' }}>Entrada</option>
                            <option value="salida"  {{ request('tipo') == 'salida'  ? 'selected' : '' }}>Salida</option>
                            <option value="ajuste"  {{ request('tipo') == 'ajuste'  ? 'selected' : '' }}>Ajuste</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="filter-label">Desde</label>
                        <input type="date" name="fecha_desde" class="form-control form-control-sm" value="{{ request('fecha_desde') }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="filter-label">Hasta</label>
                        <input type="date" name="fecha_hasta" class="form-control form-control-sm" value="{{ request('fecha_hasta') }}">
                    </div>
                    <div class="col-md-3 mb-3 d-flex gap-2">
                        <button type="submit" class="btn btn-filtrar btn-sm">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <a href="{{ route('movimientos.index') }}" class="btn btn-limpiar btn-sm">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            {{-- Tabla --}}
            <div class="data-card">
                <div class="data-card-header">
                    <h4 class="data-card-title">
                        <i class="fas fa-list"></i> Movimientos
                    </h4>
                    <small class="text-muted">{{ $movimientos->total() }} registros</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-movimientos">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Producto</th>
                                <th>Tipo</th>
                                <th>Cantidad</th>
                                <th>Stock Antes</th>
                                <th>Stock Después</th>
                                <th>Referencia</th>
                                <th>Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movimientos as $mov)
                            <tr>
                                <td><span class="id-badge">{{ $mov->id }}</span></td>
                                <td class="text-nowrap">{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <a href="{{ route('productos.show', $mov->producto_id) }}" class="product-link">
                                        {{ $mov->producto->nombre ?? '—' }}
                                    </a>
                                </td>
                                <td>
                                    @if($mov->tipo === 'entrada')
                                        <span class="badge-tipo badge-entrada"><i class="fas fa-arrow-down mr-1"></i>Entrada</span>
                                    @elseif($mov->tipo === 'salida')
                                        <span class="badge-tipo badge-salida"><i class="fas fa-arrow-up mr-1"></i>Salida</span>
                                    @else
                                        <span class="badge-tipo badge-ajuste"><i class="fas fa-exchange-alt mr-1"></i>Ajuste</span>
                                    @endif
                                </td>
                                <td class="text-center fw-bold">{{ number_format($mov->cantidad, 0) }}</td>
                                <td class="text-center">
                                    <span class="stock-pill">{{ number_format($mov->stock_antes, 0) }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="stock-pill {{ $mov->stock_despues <= 0 ? 'stock-cero' : '' }}">
                                        {{ number_format($mov->stock_despues, 0) }}
                                    </span>
                                </td>
                                <td>
                                    @if($mov->referencia_tipo === 'factura')
                                        <a href="{{ route('facturas.show', $mov->referencia_id) }}" class="ref-link ref-factura">
                                            <i class="fas fa-file-invoice mr-1"></i>Factura {{ \App\Models\Factura::formatearNumero($numerosFactura[$mov->referencia_id] ?? $mov->referencia_id) }}
                                        </a>
                                    @elseif($mov->referencia_tipo === 'anulacion_factura')
                                        <a href="{{ route('facturas.show', $mov->referencia_id) }}" class="ref-link ref-factura">
                                            <i class="fas fa-ban mr-1"></i>Anulación factura {{ \App\Models\Factura::formatearNumero($numerosFactura[$mov->referencia_id] ?? $mov->referencia_id) }}
                                        </a>
                                    @elseif($mov->referencia_tipo === 'compra')
                                        <a href="{{ route('compras.show', $mov->referencia_id) }}" class="ref-link ref-compra">
                                            <i class="fas fa-shopping-cart mr-1"></i>Compra {{ \App\Models\Compra::formatearNumero($mov->referencia_id) }}
                                        </a>
                                    @else
                                        <span class="text-muted">{{ $mov->observaciones ?? '—' }}</span>
                                    @endif
                                </td>
                                <td>{{ $mov->registradoPor->name ?? '—' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="fas fa-history"></i>
                                        <p>No hay movimientos registrados</p>
                                        <small>Los movimientos aparecerán al crear facturas o compras</small>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    {{ $movimientos->links() }}
                </div>
            </div>

        </div>
    </section>
</div>
</div>

<style>
.filter-label { font-size:.78rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.5px; display:block; margin-bottom:.3rem; }
.btn-filtrar { background:linear-gradient(135deg,#cfa63b,#e0bf6b); color:#1a1d23; border:none; border-radius:8px; padding:.5rem 1.2rem; font-weight:700; cursor:pointer; }
.btn-limpiar { background:white; border:2px solid #e5e7eb; color:#6b7280; border-radius:8px; padding:.5rem 1.2rem; font-weight:600; text-decoration:none; }
.btn-limpiar:hover { background:#f3f4f6; color:#374151; }
.gap-2 { gap:.5rem; }
.badge-tipo { padding:.3rem .7rem; border-radius:20px; font-size:.75rem; font-weight:700; display:inline-flex; align-items:center; }
.badge-entrada { background:rgba(16,185,129,.12); color:#059669; }
.badge-salida  { background:rgba(239,68,68,.12); color:#dc2626; }
.badge-ajuste  { background:rgba(99,102,241,.12); color:#6366f1; }
.stock-pill { background:#f3f4f6; color:#374151; padding:.2rem .55rem; border-radius:6px; font-size:.8rem; font-weight:700; display:inline-block; }
.stock-cero { background:#fee2e2; color:#991b1b; }
.fw-bold { font-weight:700; }
.text-nowrap { white-space:nowrap; }
.product-link { color:#374151; font-weight:600; text-decoration:none; }
.product-link:hover { color:#cfa63b; }
.ref-link { font-size:.82rem; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; }
.ref-factura { color:#cfa63b; }
.ref-compra  { color:#3b82f6; }
.ref-link:hover { text-decoration:underline; }
</style>
@endsection
