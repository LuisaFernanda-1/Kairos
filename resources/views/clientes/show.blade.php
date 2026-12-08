@extends('layouts.app')

@section('title', 'Detalles del Cliente')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-users"></i> Detalles del Cliente</h1>
                <p class="page-subtitle">Información completa del cliente #{{ str_pad($cliente->id, 4, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="col-md-4 text-right">
                <div class="header-actions">
                    <a href="{{ route('clientes.index') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i>
                        <span>Volver</span>
                    </a>
                    <a href="{{ route('clientes.edit', $cliente) }}" class="btn-primary-custom">
                        <i class="fas fa-edit"></i>
                        <span>Editar</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Información Principal --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="info-card-header">
                <div class="row">
                    <div class="col-md-8">
                        <div class="cliente-main-info">
                            <div class="cliente-icon">
                                <i class="fas fa-user-circle"></i>
                            </div>
                            <div class="cliente-details">
                                <h2 class="cliente-name">{{ $cliente->nombre }}</h2>
                                <div class="cliente-meta">
                                    <span class="meta-item">
                                        <i class="fas fa-store"></i>
                                        {{ $cliente->nombre_tienda ?? 'Sin negocio registrado' }}
                                    </span>
                                    @if($cliente->nit)
                                    <span class="meta-item">
                                        <i class="fas fa-id-card"></i>
                                        NIT: {{ $cliente->nit }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-right">
                        <div class="status-badge">
                            @if($cliente->estado)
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
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- Información de Contacto --}}
        <div class="col-lg-6 mb-4">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-address-book"></i>
                    <h4>Información de Contacto</h4>
                </div>
                <div class="detail-card-body">
                    <div class="info-list">
                        <!-- Teléfono -->
                        <div class="info-item">
                            <div class="info-icon phone-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="info-content">
                                <span class="info-label">Teléfono</span>
                                <span class="info-value">
                                    {{ $cliente->telefono ?? 'No registrado' }}
                                </span>
                            </div>
                        </div>

                        <!-- Correo -->
                        <div class="info-item">
                            <div class="info-icon email-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="info-content">
                                <span class="info-label">Correo Electrónico</span>
                                <span class="info-value">
                                    {{ $cliente->correo_electronico ?? 'No registrado' }}
                                </span>
                            </div>
                        </div>

                        <!-- Dirección -->
                        <div class="info-item">
                            <div class="info-icon address-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="info-content">
                                <span class="info-label">Dirección</span>
                                <span class="info-value">
                                    {{ $cliente->direccion ?? 'No registrada' }}
                                </span>
                            </div>
                        </div>

                        <!-- Plazo de crédito -->
                        <div class="info-item">
                            <div class="info-icon address-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="info-content">
                                <span class="info-label">Plazo de crédito</span>
                                <span class="info-value">{{ $cliente->plazo_credito_dias }} días</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Información del Negocio --}}
        <div class="col-lg-6 mb-4">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-store"></i>
                    <h4>Información del Negocio</h4>
                </div>
                <div class="detail-card-body">
                    <div class="info-list">
                        <!-- Nombre del Negocio -->
                        <div class="info-item">
                            <div class="info-icon store-icon">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div class="info-content">
                                <span class="info-label">Nombre del Negocio</span>
                                <span class="info-value">
                                    {{ $cliente->nombre_tienda ?? 'No registrado' }}
                                </span>
                            </div>
                        </div>

                        <!-- NIT -->
                        <div class="info-item">
                            <div class="info-icon doc-icon">
                                <i class="fas fa-id-card"></i>
                            </div>
                            <div class="info-content">
                                <span class="info-label">NIT / Documento</span>
                                <span class="info-value">
                                    {{ $cliente->nit ?? 'No registrado' }}
                                </span>
                            </div>
                        </div>

                        <!-- Estado del Negocio -->
                        <div class="info-item">
                            <div class="info-icon status-icon">
                                <i class="fas fa-toggle-on"></i>
                            </div>
                            <div class="info-content">
                                <span class="info-label">Estado</span>
                                <span class="info-value">
                                    @if($cliente->estado)
                                        <span class="badge badge-success-custom">
                                            <i class="fas fa-check"></i> Activo
                                        </span>
                                    @else
                                        <span class="badge badge-danger-custom">
                                            <i class="fas fa-times"></i> Inactivo
                                        </span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Información del Sistema --}}
    <div class="row">
        <div class="col-12">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="fas fa-info-circle"></i>
                    <h4>Información del Sistema</h4>
                </div>
                <div class="detail-card-body">
                    <div class="info-grid">
                        <div class="grid-item">
                            <span class="grid-label">
                                <i class="fas fa-user text-primary"></i>
                                Registrado por
                            </span>
                            <span class="grid-value">
                                {{ $cliente->usuario->name ?? 'N/A' }}
                            </span>
                        </div>

                        <div class="grid-item">
                            <span class="grid-label">
                                <i class="fas fa-calendar-plus text-success"></i>
                                Fecha de Registro
                            </span>
                            <span class="grid-value">
                                {{ $cliente->created_at->format('d/m/Y H:i') }}
                            </span>
                        </div>

                        <div class="grid-item">
                            <span class="grid-label">
                                <i class="fas fa-calendar-edit text-warning"></i>
                                Última Actualización
                            </span>
                            <span class="grid-value">
                                {{ $cliente->updated_at->format('d/m/Y H:i') }}
                            </span>
                        </div>

                        <div class="grid-item">
                            <span class="grid-label">
                                <i class="fas fa-hashtag text-info"></i>
                                ID del Cliente
                            </span>
                            <span class="grid-value">
                                #{{ str_pad($cliente->id, 4, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<style>
/* ==================== INFO CARD HEADER ==================== */
.info-card-header { background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); }
.cliente-main-info { display: flex; align-items: center; gap: 1.5rem; }
.cliente-icon { width: 80px; height: 80px; background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white; flex-shrink: 0; box-shadow: 0 4px 15px rgba(52,152,219,0.3); }
.cliente-details { flex: 1; }
.cliente-name { font-size: 1.8rem; font-weight: 700; color: #2c3e50; margin-bottom: 0.5rem; }
.cliente-meta { display: flex; gap: 1.5rem; flex-wrap: wrap; }
.meta-item { display: flex; align-items: center; gap: 0.5rem; color: #6c757d; font-size: 0.95rem; }
.meta-item i { color: #cfa63b; }
.status-badge { margin-bottom: 1rem; }
.badge-active, .badge-inactive { padding: 0.5rem 1.5rem; border-radius: 20px; font-weight: 700; font-size: 0.95rem; display: inline-flex; align-items: center; gap: 0.5rem; }
.badge-active { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); color: white; }
.badge-inactive { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; }

/* ==================== DETAIL CARD ==================== */
.detail-card { background: white; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); overflow: hidden; height: 100%; }
.detail-card-header { background: #1a1d23; padding: 1.25rem 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
.detail-card-header i { color: #cfa63b; font-size: 1.3rem; }
.detail-card-header h4 { color: white; font-size: 1.1rem; font-weight: 700; margin: 0; }
.detail-card-body { padding: 1.5rem; }

/* ==================== INFO LIST ==================== */
.info-list { display: flex; flex-direction: column; gap: 1.25rem; }
.info-item { display: flex; align-items: flex-start; gap: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 10px; transition: all 0.3s ease; }
.info-item:hover { background: #e9ecef; transform: translateX(5px); }
.info-icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
.phone-icon { background: linear-gradient(135deg, rgba(39,174,96,0.1) 0%, rgba(34,153,84,0.1) 100%); color: #27ae60; }
.email-icon { background: linear-gradient(135deg, rgba(243,156,18,0.1) 0%, rgba(230,126,34,0.1) 100%); color: #f39c12; }
.address-icon { background: linear-gradient(135deg, rgba(231,76,60,0.1) 0%, rgba(192,57,43,0.1) 100%); color: #e74c3c; }
.store-icon { background: linear-gradient(135deg, rgba(52,152,219,0.1) 0%, rgba(41,128,185,0.1) 100%); color: #3498db; }
.doc-icon { background: linear-gradient(135deg, rgba(155,89,182,0.1) 0%, rgba(142,68,173,0.1) 100%); color: #9b59b6; }
.status-icon { background: linear-gradient(135deg, rgba(46,204,113,0.1) 0%, rgba(39,174,96,0.1) 100%); color: #2ecc71; }
.info-content { display: flex; flex-direction: column; flex: 1; }
.info-label { font-size: 0.85rem; color: #6c757d; font-weight: 600; margin-bottom: 0.25rem; }
.info-value { font-size: 1rem; color: #2c3e50; font-weight: 600; }
.badge-success-custom { background: #d4edda; color: #155724; padding: 0.4rem 0.8rem; border-radius: 8px; font-weight: 600; font-size: 0.85rem; }
.badge-danger-custom { background: #f8d7da; color: #721c24; padding: 0.4rem 0.8rem; border-radius: 8px; font-weight: 600; font-size: 0.85rem; }

/* ==================== INFO GRID ==================== */
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; }
.grid-item { display: flex; flex-direction: column; gap: 0.5rem; }
.grid-label { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: #6c757d; font-size: 0.85rem; }
.grid-value { font-weight: 600; color: #2c3e50; font-size: 1rem; }

/* ==================== RESPONSIVE ==================== */
@media (max-width: 768px) {
    .cliente-main-info { flex-direction: column; text-align: center; }
    .cliente-meta { justify-content: center; }
    .cliente-name { font-size: 1.4rem; }
    .info-grid { grid-template-columns: 1fr; }
}

@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.info-card-header, .detail-card { animation: fadeIn 0.5s ease-out; }
</style>
@endsection
