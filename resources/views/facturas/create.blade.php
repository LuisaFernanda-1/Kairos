@extends('layouts.app')

@section('title', 'Crear Factura')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-file-invoice-dollar"></i> Nueva Factura</h1>
                <p class="page-subtitle">Complete el formulario para crear una nueva factura</p>
            </div>
            <div class="col-md-4 text-right">
                <a href="{{ route('facturas.index') }}" class="btn-back">
                    <i class="fas fa-arrow-left"></i><span>Volver al Listado</span>
                </a>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    <form method="POST" action="{{ route('facturas.store') }}" id="form-factura">
        @csrf

        {{-- Información General --}}
        <div class="row">
            <div class="col-12">
                <div class="form-card">
                    <div class="form-card-header">
                        <h4 class="form-card-title">
                            <i class="fas fa-info-circle"></i>
                            Información General
                        </h4>
                    </div>
                    <div class="form-card-body">
                        <div class="row">
                            <!-- Cliente -->
                            <div class="col-md-4 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-user text-primary"></i>
                                        Cliente
                                        <span class="required-star">*</span>
                                    </label>
                                    <select class="form-control form-control-modern select2" name="cliente_id" id="select-cliente" required>
                                        <option value="">Seleccione un cliente</option>
                                        @foreach($clientes as $cliente)
                                            <option value="{{ $cliente->id }}">{{ $cliente->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Fecha -->
                            <div class="col-md-4 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-calendar text-warning"></i>
                                        Fecha y Hora
                                        <span class="required-star">*</span>
                                    </label>
                                    <input type="datetime-local" class="form-control form-control-modern" name="fecha" id="fecha"
                                        value="{{ date('Y-m-d\TH:i') }}" required>
                                </div>
                            </div>

                            <!-- Vendedor -->
                            <div class="col-md-4 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-user-tie text-success"></i>
                                        Vendedor
                                    </label>
                                    <select class="form-control form-control-modern select2" name="vendedor_id">
                                        <option value="">Seleccione un vendedor (opcional)</option>
                                        @foreach($vendedores as $vendedor)
                                            <option value="{{ $vendedor->id }}">{{ $vendedor->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Agregar Productos --}}
        <div class="row mt-4">
            <div class="col-12">
                <div class="form-card">
                    <div class="form-card-header">
                        <h4 class="form-card-title">
                            <i class="fas fa-shopping-cart"></i>
                            Agregar Productos
                        </h4>
                    </div>
                    <div class="form-card-body">
                        <div class="row align-items-end">
                            <!-- Producto -->
                            <div class="col-md-3 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-box text-info"></i>
                                        Producto
                                    </label>
                                    <select class="form-control form-control-modern select2" id="select-producto">
                                        <option value="">Seleccione producto</option>
                                        @foreach($productos as $producto)
                                            <option value="{{ $producto->id }}"
                                                data-precio1="{{ $producto->precio_venta1 }}"
                                                data-precio2="{{ $producto->precio_venta2 }}"
                                                data-precio3="{{ $producto->precio_venta3 }}">
                                                {{ $producto->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Tipo Precio -->
                            <div class="col-md-2 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-tag text-warning"></i>
                                        Tipo Precio
                                    </label>
                                    <select class="form-control form-control-modern" id="tipo-precio">
                                        <option value="precio1">Precio 1</option>
                                        <option value="precio2">Precio 2</option>
                                        <option value="precio3">Precio 3</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Cantidad -->
                            <div class="col-md-2 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-hashtag text-success"></i>
                                        Cantidad
                                    </label>
                                    <input type="number" class="form-control form-control-modern" id="cantidad" min="1" value="1">
                                </div>
                            </div>

                            <!-- Precio Unitario -->
                            <div class="col-md-2 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-dollar-sign text-primary"></i>
                                        Precio Unit.
                                    </label>
                                    <input type="number" class="form-control form-control-modern" id="precio-unitario" readonly>
                                </div>
                            </div>

                            <!-- Subtotal -->
                            <div class="col-md-2 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-calculator text-info"></i>
                                        Subtotal
                                    </label>
                                    <input type="number" class="form-control form-control-modern" id="subtotal" readonly>
                                </div>
                            </div>

                            <!-- Botón Agregar -->
                            <div class="col-md-1 mb-3">
                                <button type="button" class="btn btn-add-product w-100" id="btn-agregar-detalle" title="Agregar producto">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabla de Detalles --}}
        <div class="row mt-4">
            <div class="col-12">
                <div class="form-card">
                    <div class="form-card-header">
                        <h4 class="form-card-title">
                            <i class="fas fa-list"></i>
                            Detalle de la Factura
                        </h4>
                    </div>
                    <div class="form-card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-details m-0" id="tabla-detalles">
                                <thead>
                                    <tr>
                                        <th>
                                            <i class="fas fa-box mr-2"></i>
                                            Producto
                                        </th>
                                        <th class="text-center">
                                            <i class="fas fa-hashtag mr-2"></i>
                                            Cantidad
                                        </th>
                                        <th class="text-right">
                                            <i class="fas fa-dollar-sign mr-2"></i>
                                            Precio Unit.
                                        </th>
                                        <th class="text-right">
                                            <i class="fas fa-calculator mr-2"></i>
                                            Subtotal
                                        </th>
                                        <th class="text-center" style="width: 100px;">
                                            <i class="fas fa-cogs mr-2"></i>
                                            Acciones
                                        </th>
                                    </tr>
                                </thead>
                                <tbody id="detalles-body">
                                    <tr class="empty-state">
                                        <td colspan="5" class="text-center py-5">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                            <p class="text-muted mb-0">No hay productos agregados</p>
                                            <small class="text-muted">Seleccione un producto y haga clic en agregar</small>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="table-total">
                                    <tr class="tfoot-sub">
                                        <th colspan="3" class="text-right" style="background:#f1f5f9;color:#64748b;padding:.8rem 1rem;font-weight:600;border:none;">
                                            Subtotal:
                                        </th>
                                        <th class="text-right" style="background:#f1f5f9;color:#374151;padding:.8rem 1rem;font-weight:700;border:none;">
                                            <span id="subtotal-general">$0</span>
                                        </th>
                                        <th style="background:#f1f5f9;border:none;"></th>
                                    </tr>
                                    <tr class="tfoot-iva">
                                        <th colspan="3" class="text-right" style="background:#f1f5f9;color:#64748b;padding:.8rem 1rem;font-weight:600;border:none;">
                                            IVA (19%):
                                        </th>
                                        <th class="text-right" style="background:#f1f5f9;color:#374151;padding:.8rem 1rem;font-weight:700;border:none;">
                                            <span id="iva-general">$0</span>
                                        </th>
                                        <th style="background:#f1f5f9;border:none;"></th>
                                    </tr>
                                    <tr>
                                        <th colspan="3" class="text-right">
                                            <span class="total-label">TOTAL A PAGAR:</span>
                                        </th>
                                        <th class="text-right">
                                            <span class="total-amount" id="total-general">$0.00</span>
                                        </th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Observaciones --}}
        <div class="row mt-4">
            <div class="col-12">
                <div class="form-card">
                    <div class="form-card-header">
                        <h4 class="form-card-title">
                            <i class="fas fa-sticky-note"></i>
                            Observaciones Adicionales
                        </h4>
                    </div>
                    <div class="form-card-body">
                        <div class="form-group-modern mb-0">
                            <label class="form-label-modern">
                                <i class="fas fa-comment-alt text-secondary"></i>
                                Notas u Observaciones
                            </label>
                            <textarea name="observaciones" class="form-control form-control-modern" rows="4"
                                placeholder="Ingrese cualquier nota u observación adicional sobre esta factura..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modalidad de Pago --}}
        <div class="row mt-4">
            <div class="col-12">
                <div class="form-card">
                    <div class="form-card-header">
                        <h4 class="form-card-title">
                            <i class="fas fa-cash-register"></i>
                            Modalidad de Pago
                        </h4>
                    </div>
                    <div class="form-card-body">
                        <input type="hidden" name="modalidad_pago" id="modalidad_pago" value="credito">
                        <div class="modalidad-toggle">
                            <button type="button" class="modalidad-btn modalidad-credito active" id="opt-credito"
                                    onclick="seleccionarModalidad('credito')">
                                <i class="fas fa-clock"></i> A crédito
                            </button>
                            <button type="button" class="modalidad-btn modalidad-contado" id="opt-contado"
                                    onclick="seleccionarModalidad('contado')">
                                <i class="fas fa-money-bill-wave"></i> Contado
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Botones de Acción --}}
        <div class="row mt-4 mb-4">
            <div class="col-12">
                <div class="action-buttons-container">
                    <button type="submit" class="btn-save-modern">
                        <i class="fas fa-save"></i>
                        <span>Guardar Factura</span>
                    </button>
                    <a href="{{ route('facturas.index') }}" class="btn-cancel-modern">
                        <i class="fas fa-times"></i>
                        <span>Cancelar</span>
                    </a>
                </div>
            </div>
        </div>

    </form>

</div>
</div>

<style>
.form-card { background: white; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); overflow: hidden; margin-bottom: 0; }
.form-card-header { background: #fff; border-bottom: 2px solid #f3f4f6; border-left: 4px solid #cfa63b; padding: 1.1rem 1.5rem; }
.form-card-title { color: #111827; font-size: 1rem; font-weight: 700; margin: 0; display: flex; align-items: center; }
.form-card-title i { color: #cfa63b; margin-right: 0.45rem; font-size: .9rem; }
.form-card-body { padding: 1.75rem 1.5rem; }
.form-label-modern { font-weight: 600; color: #2c3e50; margin-bottom: 0.5rem; font-size: 0.9rem; display: flex; align-items: center; gap: 0.5rem; }
.required-star { color: #e74c3c; font-weight: 700; }
.form-control-modern { border: 2px solid #e9ecef; border-radius: 8px; padding: 0.72rem 1rem; font-size: 0.92rem; transition: all 0.3s ease; width: 100%; min-height: 46px; color: #2c3e50; }
.form-control-modern:focus { border-color: #94a3b8; box-shadow: 0 0 0 3px rgba(148,163,184,0.15); outline: none; }
input.form-control-modern[readonly] { background-color: #f8f9fa; cursor: not-allowed; }
select.form-control-modern { cursor: pointer; appearance: auto; }
select.form-control-modern:focus { border-color: #94a3b8; box-shadow: 0 0 0 3px rgba(148,163,184,0.15); }

/* Select2 override */
.select2-container .select2-selection--single { height: 46px !important; border: 2px solid #e2e8f0 !important; border-radius: 8px !important; display: flex; align-items: center; }
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 46px !important; padding: 0 1rem !important; font-size: 0.92rem; color: #2c3e50; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 44px !important; right: 8px !important; }
.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--single { border-color: #94a3b8 !important; box-shadow: 0 0 0 3px rgba(148,163,184,0.15) !important; outline: none !important; }
.select2-container--default .select2-results__option--highlighted { background-color: #f1f5f9 !important; color: #2c3e50 !important; }
.select2-dropdown { border: 1px solid #e2e8f0 !important; border-radius: 8px !important; margin-top: 3px; box-shadow: 0 8px 24px rgba(0,0,0,.1) !important; }
.select2-search--dropdown .select2-search__field { border: 1.5px solid #e2e8f0; border-radius: 6px; padding: .4rem .7rem; font-size: .88rem; outline: none; }
.select2-search--dropdown .select2-search__field:focus { border-color: #94a3b8; }
.error-text { display: block; color: #e74c3c; font-size: 0.85rem; margin-top: 0.4rem; }

/* ==================== BOTÓN AGREGAR PRODUCTO ==================== */
.btn-add-product { background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border: none; color: white; padding: 0.6rem; border-radius: 8px; font-size: 1.2rem; transition: all 0.3s ease; height: 46px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(207,166,59,0.3); }
.btn-add-product:hover { background: linear-gradient(135deg, #e0bf6b 0%, #cfa63b 100%); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(207,166,59,0.4); }

/* ==================== TABLA DE DETALLES ==================== */
.table-details { border-collapse: separate; border-spacing: 0; }
.table-details thead { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); }
.table-details thead th { font-weight: 700; color: #2c3e50; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; padding: 1rem; border-bottom: 2px solid #dee2e6; }
.table-details thead th i { color: #cfa63b; }
.table-details tbody td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f0f0f0; }
.table-details tbody tr:hover { background: #f8f9fa; }
.empty-state td { background: #f8f9fa !important; }
.table-total { background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%); }
.table-total th { color: white; padding: 1.25rem; font-size: 1rem; border: none; }
.total-label { font-weight: 700; font-size: 1.1rem; }
.total-amount { font-weight: 800; font-size: 1.5rem; color: #cfa63b; }

/* ==================== BOTÓN ELIMINAR EN TABLA ==================== */
.btn-delete-row { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); border: none; color: white; padding: 0.4rem 0.8rem; border-radius: 6px; font-size: 0.85rem; transition: all 0.3s ease; cursor: pointer; }
.btn-delete-row:hover { background: linear-gradient(135deg, #c0392b 0%, #e74c3c 100%); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(231,76,60,0.4); }

/* ==================== ACTION BUTTONS ==================== */
.action-buttons-container { background: white; padding: 1.25rem 1.5rem; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); display: flex; gap: 0.75rem; justify-content: center; }
.btn-save-modern { background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border: none; color: white; padding: 0.75rem 2.25rem; border-radius: 10px; font-weight: 700; font-size: .9rem; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.6rem; cursor: pointer; box-shadow: 0 4px 14px rgba(207,166,59,0.3); }
.btn-save-modern:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(207,166,59,0.4); color: white; }
.btn-cancel-modern { background: white; border: 2px solid #e9ecef; color: #495057; padding: 0.8rem 2.5rem; border-radius: 10px; font-weight: 700; font-size: 1rem; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 0.75rem; text-decoration: none; }
.btn-cancel-modern:hover { background: #e74c3c; border-color: #e74c3c; color: white; transform: translateY(-3px); box-shadow: 0 6px 20px rgba(231,76,60,0.3); text-decoration: none; }

/* ==================== RESPONSIVE ==================== */
@media (max-width: 768px) {
    .form-card-body { padding: 1.5rem 1rem; }
    .action-buttons-container { flex-direction: column; }
    .btn-save-modern, .btn-cancel-modern { width: 100%; justify-content: center; }
    .table-details thead th { font-size: 0.75rem; padding: 0.75rem 0.5rem; }
    .table-details tbody td { padding: 0.75rem 0.5rem; font-size: 0.85rem; }
}


/* ==================== MODALIDAD DE PAGO ==================== */
.modalidad-toggle { display:flex; gap:.75rem; }
.modalidad-btn { flex:1; padding:.8rem; border-radius:10px; border:2px solid #e9ecef; background:white; font-weight:700; font-size:.9rem; cursor:pointer; transition:all .2s ease; display:flex; align-items:center; justify-content:center; gap:.45rem; color:#9ca3af; }
.modalidad-btn i { font-size:.95rem; }
.modalidad-btn:not(.active):hover { border-color:#cfa63b; color:#b8942e; background:#fffdf5; }
.modalidad-btn.modalidad-credito.active { border-color:#e74c3c; background:rgba(231,76,60,.06); color:#e74c3c; }
.modalidad-btn.modalidad-contado.active { border-color:#27ae60; background:rgba(39,174,96,.06); color:#27ae60; }
</style>
@endsection

@push('scripts')
<script src="{{ asset('backend/dist/js/factura.js') }}"></script>
<script>
function seleccionarModalidad(valor) {
    document.getElementById('modalidad_pago').value = valor;
    document.getElementById('opt-credito').classList.toggle('active', valor === 'credito');
    document.getElementById('opt-contado').classList.toggle('active', valor === 'contado');
}
</script>
@endpush
