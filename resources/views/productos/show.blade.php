@extends('layouts.app')

@section('title', 'Detalles del Producto')

@section('content')
<div class="content-wrapper">

    {{-- Header Section --}}
    <div class="content-header">
        <div class="container-fluid">
            <div class="page-header-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="page-title">
                            <i class="fas fa-boxes"></i>
                            Detalles del Producto
                        </h1>
                        <p class="page-subtitle">
                            Información completa del producto #{{ str_pad($producto->id, 4, '0', STR_PAD_LEFT) }}
                        </p>
                    </div>
                    <div class="col-md-4 text-right">
                        <div class="header-actions">
                            <a href="{{ route('productos.index') }}" class="btn btn-back">
                                <i class="fas fa-arrow-left"></i>
                                <span>Volver</span>
                            </a>
                            <a href="{{ route('productos.edit', $producto) }}" class="btn btn-primary-custom">
                                <i class="fas fa-edit"></i>
                                <span>Editar</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            
            {{-- Información Principal --}}
            <div class="row mb-4">
                <div class="col-12">
                    <div class="info-card-header">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="product-main-info">
                                    <div class="product-icon">
                                        <i class="fas fa-cube"></i>
                                    </div>
                                    <div class="product-details">
                                        <h2 class="product-name">{{ $producto->nombre }}</h2>
                                        <div class="product-meta">
                                            <span class="meta-item">
                                                <i class="fas fa-barcode"></i>
                                                ID: {{ str_pad($producto->id, 4, '0', STR_PAD_LEFT) }}
                                            </span>
                                            <span class="meta-item">
                                                <i class="fas fa-truck"></i>
                                                {{ $producto->proveedor->nombre ?? 'Sin proveedor' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-right">
                                <div class="status-badge">
                                    @if($producto->estado)
                                        <span class="badge-active">
                                            <i class="fas fa-check-circle"></i>
                                            Activo
                                        </span>
                                    @else
                                        <span class="badge-inactive">
                                            <i class="fas fa-times-circle"></i>
                                            Inactivo
                                        </span>
                                    @endif
                                </div>
                                @if($producto->stockActual <= $producto->stockMinimo)
                                    <div class="stock-alert">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Stock Bajo
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- Información de Precios --}}
                <div class="col-lg-6 mb-4">
                    <div class="detail-card">
                        <div class="detail-card-header">
                            <i class="fas fa-dollar-sign"></i>
                            <h4>Información de Precios</h4>
                        </div>
                        <div class="detail-card-body">
                            <div class="price-grid">
                                <div class="price-item price-compra">
                                    <div class="price-label">
                                        <i class="fas fa-shopping-cart"></i>
                                        Precio Compra
                                    </div>
                                    <div class="price-value">
                                        ${{ number_format($producto->precio_compra, 0, ',', '.') }}
                                    </div>
                                </div>

                                <div class="price-item price-venta1">
                                    <div class="price-label">
                                        <i class="fas fa-tag"></i>
                                        Precio Venta 1
                                    </div>
                                    <div class="price-value">
                                        ${{ number_format($producto->precio_venta1, 0, ',', '.') }}
                                    </div>
                                    <div class="price-profit">
                                        Ganancia: ${{ number_format($producto->precio_venta1 - $producto->precio_compra, 0, ',', '.') }}
                                    </div>
                                </div>

                                @if($producto->precio_venta2)
                                <div class="price-item price-venta2">
                                    <div class="price-label">
                                        <i class="fas fa-tags"></i>
                                        Precio Venta 2
                                    </div>
                                    <div class="price-value">
                                        ${{ number_format($producto->precio_venta2, 0, ',', '.') }}
                                    </div>
                                    <div class="price-profit">
                                        Ganancia: ${{ number_format($producto->precio_venta2 - $producto->precio_compra, 0, ',', '.') }}
                                    </div>
                                </div>
                                @endif

                                @if($producto->precio_venta3)
                                <div class="price-item price-venta3">
                                    <div class="price-label">
                                        <i class="fas fa-tags"></i>
                                        Precio Venta 3
                                    </div>
                                    <div class="price-value">
                                        ${{ number_format($producto->precio_venta3, 0, ',', '.') }}
                                    </div>
                                    <div class="price-profit">
                                        Ganancia: ${{ number_format($producto->precio_venta3 - $producto->precio_compra, 0, ',', '.') }}
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Información de Inventario --}}
                <div class="col-lg-6 mb-4">
                    <div class="detail-card">
                        <div class="detail-card-header">
                            <i class="fas fa-boxes"></i>
                            <h4>Información de Inventario</h4>
                        </div>
                        <div class="detail-card-body">
                            <div class="inventory-stats">
                                <div class="stat-box stat-stock">
                                    <div class="stat-icon">
                                        <i class="fas fa-cubes"></i>
                                    </div>
                                    <div class="stat-content">
                                        <span class="stat-label">Stock Actual</span>
                                        <span class="stat-value {{ $producto->stockActual <= $producto->stockMinimo ? 'text-danger' : 'text-success' }}">
                                            {{ $producto->stockActual }}
                                        </span>
                                    </div>
                                </div>

                                <div class="stat-box stat-minimo">
                                    <div class="stat-icon">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                    <div class="stat-content">
                                        <span class="stat-label">Stock Mínimo</span>
                                        <span class="stat-value">{{ $producto->stockMinimo }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="stock-progress">
                                @php
                                    $percentage = $producto->stockMinimo > 0 
                                        ? min(($producto->stockActual / ($producto->stockMinimo * 2)) * 100, 100) 
                                        : 100;
                                    $progressClass = $percentage <= 50 ? 'danger' : ($percentage <= 75 ? 'warning' : 'success');
                                @endphp
                                <div class="progress-label">Nivel de Stock</div>
                                <div class="progress" style="height: 25px;">
                                    <div class="progress-bar bg-{{ $progressClass }}" 
                                         role="progressbar" 
                                         style="width: {{ $percentage }}%;"
                                         aria-valuenow="{{ $percentage }}" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                        {{ number_format($percentage, 0) }}%
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Información Adicional --}}
            <div class="row">
                <div class="col-12">
                    <div class="detail-card">
                        <div class="detail-card-header">
                            <i class="fas fa-info-circle"></i>
                            <h4>Información Adicional</h4>
                        </div>
                        <div class="detail-card-body">
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label">
                                        <i class="fas fa-truck text-primary"></i>
                                        Proveedor
                                    </span>
                                    <span class="info-value">
                                        {{ $producto->proveedor->nombre ?? 'No asignado' }}
                                    </span>
                                </div>

                                <div class="info-item">
                                    <span class="info-label">
                                        <i class="fas fa-user text-success"></i>
                                        Registrado por
                                    </span>
                                    <span class="info-value">
                                        {{ $producto->registradoPor->name ?? 'N/A' }}
                                    </span>
                                </div>

                                <div class="info-item">
                                    <span class="info-label">
                                        <i class="fas fa-calendar-plus text-info"></i>
                                        Fecha de Creación
                                    </span>
                                    <span class="info-value">
                                        {{ $producto->created_at->format('d/m/Y H:i') }}
                                    </span>
                                </div>

                                <div class="info-item">
                                    <span class="info-label">
                                        <i class="fas fa-calendar-edit text-warning"></i>
                                        Última Actualización
                                    </span>
                                    <span class="info-value">
                                        {{ $producto->updated_at->format('d/m/Y H:i') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<style>
/* ==================== INFO CARD HEADER ==================== */
.info-card-header {
    background: white;
    padding: 1.75rem 2rem;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05);
}

.product-main-info {
    display: flex;
    align-items: center;
    gap: 1.5rem;
}

.product-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%);
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    flex-shrink: 0;
    box-shadow: 0 4px 15px rgba(207, 166, 59, 0.3);
}

.product-details {
    flex: 1;
}

.product-name {
    font-size: 1.8rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

.product-meta {
    display: flex;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #6c757d;
    font-size: 0.95rem;
}

.meta-item i {
    color: #cfa63b;
}

.status-badge {
    margin-bottom: 1rem;
}

.badge-active,
.badge-inactive {
    padding: 0.5rem 1.5rem;
    border-radius: 20px;
    font-weight: 700;
    font-size: 0.95rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.badge-active {
    background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
    color: white;
}

.badge-inactive {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: white;
}

.stock-alert {
    background: #fff3cd;
    border: 2px solid #ffc107;
    color: #856404;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* ==================== DETAIL CARD ==================== */
.detail-card {
    background: white;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05);
    overflow: hidden;
    height: 100%;
}

.detail-card-header {
    background: #fff;
    border-bottom: 2px solid #f3f4f6;
    border-left: 4px solid #cfa63b;
    padding: 1.1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.6rem;
}

.detail-card-header i {
    color: #cfa63b;
    font-size: 1rem;
}

.detail-card-header h4 {
    color: #111827;
    font-size: 1rem;
    font-weight: 700;
    margin: 0;
}

.detail-card-body {
    padding: 1.5rem;
}

/* ==================== PRICE GRID ==================== */
.price-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.price-item {
    background: #f8f9fa;
    padding: 1.25rem;
    border-radius: 10px;
    border-left: 4px solid;
    transition: all 0.3s ease;
}

.price-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.price-compra {
    border-left-color: #e74c3c;
}

.price-venta1 {
    border-left-color: #27ae60;
}

.price-venta2 {
    border-left-color: #3498db;
}

.price-venta3 {
    border-left-color: #9b59b6;
}

.price-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: #6c757d;
    margin-bottom: 0.5rem;
    font-weight: 600;
    text-transform: uppercase;
}

.price-value {
    font-size: 1.5rem;
    font-weight: 800;
    color: #2c3e50;
}

.price-profit {
    font-size: 0.8rem;
    color: #27ae60;
    margin-top: 0.25rem;
    font-weight: 600;
}

/* ==================== INVENTORY STATS ==================== */
.inventory-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.stat-box {
    background: #f8f9fa;
    padding: 1.25rem;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.stat-stock .stat-icon {
    background: linear-gradient(135deg, rgba(52, 152, 219, 0.1) 0%, rgba(41, 128, 185, 0.1) 100%);
    color: #3498db;
}

.stat-minimo .stat-icon {
    background: linear-gradient(135deg, rgba(243, 156, 18, 0.1) 0%, rgba(230, 126, 34, 0.1) 100%);
    color: #f39c12;
}

.stat-content {
    display: flex;
    flex-direction: column;
}

.stat-label {
    font-size: 0.85rem;
    color: #6c757d;
    font-weight: 600;
}

.stat-value {
    font-size: 1.8rem;
    font-weight: 800;
    color: #2c3e50;
}

.stock-progress {
    margin-top: 1rem;
}

.progress-label {
    font-size: 0.9rem;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

/* ==================== INFO GRID ==================== */
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.info-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    color: #6c757d;
    font-size: 0.85rem;
}

.info-value {
    font-weight: 600;
    color: #2c3e50;
    font-size: 1rem;
}

/* ==================== RESPONSIVE ==================== */
@media (max-width: 768px) {
    .product-main-info {
        flex-direction: column;
        text-align: center;
    }

    .product-meta {
        justify-content: center;
    }

    .product-name {
        font-size: 1.4rem;
    }

    .price-grid,
    .inventory-stats,
    .info-grid {
        grid-template-columns: 1fr;
    }
}

/* ==================== ANIMATIONS ==================== */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.info-card-header,
.detail-card {
    animation: fadeIn 0.5s ease-out;
}
</style>
@endsection