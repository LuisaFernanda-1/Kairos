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
                                        value="{{ date('Y-m-d\TH:i') }}" max="{{ date('Y-m-d') }}T23:59" required>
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
                                    <input type="number" class="form-control form-control-modern" id="cantidad" min="1" step="1" value="1">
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
                                        <th class="text-center" style="width:50px;">
                                            <i class="fas fa-hashtag mr-1"></i>
                                            #
                                        </th>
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
                                        <th class="text-center">
                                            Descuento
                                            <i class="fas fa-info-circle desc-help" data-toggle="tooltip" data-placement="top" title="Aplica sobre esta línea únicamente, antes de calcular la base gravable y el IVA"></i>
                                        </th>
                                        <th class="text-right">
                                            <i class="fas fa-calculator mr-2"></i>
                                            Subtotal
                                        </th>
                                        <th class="text-center" style="width: 110px;">
                                            <i class="fas fa-cogs mr-2"></i>
                                            Acciones
                                        </th>
                                    </tr>
                                </thead>
                                <tbody id="detalles-body">
                                    <tr class="empty-state">
                                        <td colspan="7" class="text-center py-5">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                            <p class="text-muted mb-0">No hay productos agregados</p>
                                            <small class="text-muted">Seleccione un producto y haga clic en agregar</small>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="table-tfoot">
                                    <tr class="total-row total-row-descuento">
                                        <td colspan="4" class="text-right total-label">
                                            <strong>Descuento General
                                                <i class="fas fa-info-circle desc-help" data-toggle="tooltip" data-placement="top" title="Aplica sobre el total de todas las líneas (no por línea)"></i>
                                            </strong>
                                        </td>
                                        <td colspan="3">
                                            <div class="descuento-general-controls">
                                                <select id="descuento-general-tipo" class="form-control form-control-sm desc-celda">
                                                    <option value="">Sin descuento</option>
                                                    <option value="porcentaje">Porcentaje (%)</option>
                                                    <option value="fijo">Fijo ($)</option>
                                                </select>
                                                <input type="number" id="descuento-general-valor"
                                                       class="form-control form-control-sm desc-celda"
                                                       min="0" step="0.01" placeholder="0.00">
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="total-row total-row-breakdown">
                                        <td colspan="4" class="text-right total-label">Subtotal Bruto</td>
                                        <td colspan="3" class="total-val"><span id="sn-subtotal-bruto">0,00</span></td>
                                    </tr>
                                    <tr class="total-row total-row-breakdown">
                                        <td colspan="4" class="text-right total-label">Descuento aplicado</td>
                                        <td colspan="3" class="total-val total-val-neg"><span id="sn-descuento">-0,00</span></td>
                                    </tr>
                                    <tr class="total-row total-row-breakdown">
                                        <td colspan="4" class="text-right total-label">Base Gravable</td>
                                        <td colspan="3" class="total-val"><span id="sn-base">0,00</span></td>
                                    </tr>
                                    <tr class="total-row total-row-breakdown">
                                        <td colspan="4" class="text-right total-label">IVA ({{ \App\Support\Iva::etiqueta() }})</td>
                                        <td colspan="3" class="total-val"><span id="sn-iva">0,00</span></td>
                                    </tr>
                                    <tr class="total-row total-row-final">
                                        <td colspan="4" class="text-right">
                                            <strong>TOTAL A PAGAR:</strong>
                                        </td>
                                        <td colspan="3">
                                            <span class="total-badge">
                                                $<span id="total-general">0,00</span>
                                            </span>
                                        </td>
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
                                <span class="modalidad-icon"><i class="fas fa-clock"></i></span>
                                <span class="modalidad-info">
                                    <span class="modalidad-nombre">
                                        A crédito <span class="modalidad-check"><i class="fas fa-check"></i></span>
                                    </span>
                                    <span class="modalidad-desc">Se registra como pendiente de pago; se abona posteriormente.</span>
                                </span>
                            </button>
                            <button type="button" class="modalidad-btn modalidad-contado" id="opt-contado"
                                    onclick="seleccionarModalidad('contado')">
                                <span class="modalidad-icon"><i class="fas fa-money-bill-wave"></i></span>
                                <span class="modalidad-info">
                                    <span class="modalidad-nombre">
                                        Contado <span class="modalidad-check"><i class="fas fa-check"></i></span>
                                    </span>
                                    <span class="modalidad-desc">Deja la factura pagada de inmediato (saldo pendiente $0).</span>
                                </span>
                            </button>
                        </div>
                        <small class="modalidad-hint">
                            <i class="fas fa-info-circle"></i>
                            Seleccione cómo se administrará el pago de esta factura.
                        </small>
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
.form-card-header { background: #1a1d23; border-bottom: 2px solid #cfa63b; padding: 1.25rem 1.5rem; }
.form-card-title { color: white; font-size: 1.2rem; font-weight: 700; margin: 0; display: flex; align-items: center; gap: .1rem; }
.form-card-title i { color: #cfa63b; margin-right: 0.5rem; }
.form-card-body { padding: 2rem 1.5rem; }
.form-card-body.p-0 { padding: 0; }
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
.table-details tbody td:nth-child(7) { white-space: nowrap; }
.empty-state td { background: #f8f9fa !important; }
.row-num { display: inline-block; width: 24px; height: 24px; background: #eef2f7; color: #475569; border: 1px solid #dbe2ea; border-radius: 50%; line-height: 22px; text-align: center; font-size: 0.78rem; font-weight: 600; }
.linea-subtotal { font-variant-numeric: tabular-nums; font-weight: 600; }

/* ── Ayuda de columnas (tooltips) ── */
.desc-help { cursor:help; color:#94a3b8; font-size:.75rem; vertical-align:middle; margin-left:.1rem; }
.desc-help:hover { color:#cfa63b; }
.table-details thead .desc-help { color:#cfa63b; }

/* ── Fila en edición resaltada ── */
.fila-editando { background:#fdf6e9 !important; box-shadow:inset 3px 0 0 #cfa63b; }
.fila-editando td { border-color:#f0d9a8 !important; }
.table-details tbody tr.fila-editando:hover { background:#fdf6e9 !important; }

/* ── Botón Editar / Eliminar línea ── */
.btn-row-accion { display:inline-flex; align-items:center; justify-content:center; gap:0.4rem; border:none; color:#fff; border-radius:7px; font-size:0.78rem; font-weight:700; padding:0.42rem 0.7rem; cursor:pointer; transition:all 0.18s ease; margin:0 0.15rem; min-height:34px; line-height:1; white-space:nowrap; }
.btn-row-accion i { font-size:0.9rem; }
.btn-editar-fila { background:linear-gradient(135deg,#2c3e50,#34495e); }
.btn-editar-fila:hover { transform:translateY(-1px); box-shadow:0 3px 8px rgba(44,62,80,.3); }
.btn-eliminar-fila { background:linear-gradient(135deg,#e74c3c,#c0392b); }
.btn-eliminar-fila:hover { transform:translateY(-1px); box-shadow:0 3px 8px rgba(231,76,60,.3); }

/* ── Descuento por línea ── */
.desc-linea-controls { display:flex; align-items:center; gap:.35rem; justify-content:center; }
.desc-linea-controls select { width:70px; min-height:34px; padding:.3rem .5rem; border:2px solid #e2e8f0; border-radius:6px; font-size:.8rem; color:#2c3e50; }
.desc-linea-controls input { width:90px; min-height:34px; padding:.3rem .5rem; border:2px solid #e2e8f0; border-radius:6px; font-size:.8rem; color:#2c3e50; }
.desc-linea-controls select:focus, .desc-linea-controls input:focus { border-color:#cfa63b; outline:none; box-shadow:0 0 0 3px rgba(207,166,59,.12); }

/* ── Descuento general + resumen ── */
.table-tfoot { background:#fff; }
.total-row-descuento { background:#fdf6e9 !important; border-top:2px solid #f0d9a8 !important; }
.total-row-descuento > td { padding:1rem !important; }
.total-label { font-size:.9rem; color:#1e293b; font-weight:600; }
.total-label i { color:#94a3b8; }
.descuento-general-controls { display:flex; align-items:center; gap:.5rem; justify-content:flex-end; }
.descuento-general-controls .desc-celda { min-height:38px; }
.descuento-general-controls select { width:170px; }
.descuento-general-controls input { width:130px; text-align:right; }

.total-row-breakdown { background:#fff !important; }
.total-row-breakdown > td { padding:.6rem 1.2rem !important; border-top:0 !important; }
.total-row-breakdown .total-label { color:#64748b; font-size:.85rem; font-weight:600; }
.total-row-breakdown .total-val { font-weight:700; color:#0f172a; text-align:right; font-size:.98rem; font-variant-numeric:tabular-nums; }
.total-val-neg { color:#b91c1c !important; }

.total-row-final { background:#f1f5f9 !important; }
.total-row-final > td { padding:1.2rem !important; border-top:2px solid #cbd5e1 !important; }
.total-row-final .total-label { font-size:1.05rem; color:#1e293b; font-weight:800; text-transform:uppercase; letter-spacing:.5px; }
.total-badge { display:inline-block; background:linear-gradient(135deg,#cfa63b,#e0bf6b); color:#fff; font-weight:800; font-size:1.3rem; padding:.4rem 1.1rem; border-radius:10px; box-shadow:0 4px 14px rgba(207,166,59,.35); font-variant-numeric:tabular-nums; line-height:1.2; }

/* ── BOTÓN AGREGAR EN MODO EDICIÓN ── */
.btn-add-product.btn-editar-mode { background:linear-gradient(135deg,#2c3e50,#34495e); box-shadow:0 4px 15px rgba(44,62,80,.3); }

/* ==================== BOTÓN ELIMINAR EN TABLA (obsoleto) ==================== */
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
    .modalidad-toggle { grid-template-columns: 1fr; }
}


/* ==================== MODALIDAD DE PAGO ==================== */
.modalidad-toggle { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
.modalidad-btn {
    position: relative;
    display:flex; align-items:center; gap:.85rem;
    padding:1.15rem 1.25rem;
    border-radius:12px;
    border:2px solid #e9ecef;
    background:white;
    cursor:pointer;
    transition:all .25s ease;
    text-align:left;
}
.modalidad-icon {
    width:46px; height:46px; flex-shrink:0;
    border-radius:12px;
    background:#f1f5f9; border:1.5px solid #e2e8f0;
    display:flex; align-items:center; justify-content:center;
    font-size:1.3rem; color:#64748b;
    transition:all .25s ease;
}
.modalidad-info { display:flex; flex-direction:column; min-width:0; }
.modalidad-nombre { font-size:1.02rem; font-weight:800; color:#111827; display:flex; align-items:center; gap:.4rem; transition:color .25s ease; }
.modalidad-desc { font-size:.78rem; color:#6b7280; margin-top:.15rem; line-height:1.35; }
.modalidad-check { opacity:0; transform:scale(.5); transition:all .25s ease; color:#cfa63b; font-size:.85rem; }
.modalidad-btn:not(.active):hover { border-color:#cfa63b; background:#fffdf5; transform:translateY(-1px); box-shadow:0 6px 16px rgba(207,166,59,.12); }
.modalidad-btn:not(.active):hover .modalidad-icon { border-color:#e6c66f; color:#b8942e; background:#fff8e7; }
.modalidad-btn.active { border-color:#1a1d23; background:#1a1d23; box-shadow:0 8px 20px rgba(26,29,35,.22); }
.modalidad-btn.active .modalidad-icon { background:rgba(207,166,59,.15); border-color:rgba(207,166,59,.45); color:#cfa63b; }
.modalidad-btn.active .modalidad-nombre { color:#fff; }
.modalidad-btn.active .modalidad-desc { color:rgba(255,255,255,.56); }
.modalidad-btn.active .modalidad-check { opacity:1; transform:scale(1); }
.modalidad-hint { display:flex; align-items:center; gap:.45rem; margin-top:.9rem; font-size:.76rem; color:#9ca3af; }
.modalidad-hint i { color:#cfa63b; }
</style>
@endsection

@push('scripts')
<script>window.KAIROS_IVA_TARIFA = {{ \App\Support\Iva::porcentaje() }};</script>
<script src="{{ asset('backend/dist/js/factura.js') }}?v={{ filemtime(public_path('backend/dist/js/factura.js')) }}"></script>
<script>
$(function () {
    $('[data-toggle="tooltip"]').tooltip({ trigger: 'hover focus' });
});
function seleccionarModalidad(valor) {
    document.getElementById('modalidad_pago').value = valor;
    document.getElementById('opt-credito').classList.toggle('active', valor === 'credito');
    document.getElementById('opt-contado').classList.toggle('active', valor === 'contado');
}
</script>
@endpush
