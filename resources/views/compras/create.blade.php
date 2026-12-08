@extends('layouts.app')

@section('title', 'Registrar Compra')

@section('content')
<div class="content-wrapper">
<div style="padding:1.5rem;">

            <div class="page-header-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="page-title">
                            <i class="fas fa-shopping-cart"></i>
                            Registrar Compra
                        </h1>
                        <p class="page-subtitle">Complete el formulario para registrar una nueva compra</p>
                    </div>
                    <div class="col-md-4 text-right">
                        <a href="{{ route('compras.index') }}" class="btn-back">
                            <i class="fas fa-arrow-left"></i>
                            <span>Volver al Listado</span>
                        </a>
                    </div>
                </div>
                </div>

    @include('layouts.partial.msg')

            <form method="POST" action="{{ route('compras.store') }}" id="form-compra">
                @csrf

                {{-- Datos Principales --}}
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
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-truck text-success"></i>
                                                Proveedor
                                                <span class="required-star">*</span>
                                            </label>
                                            <select class="form-control form-control-modern select2"
                                                    name="proveedor_id"
                                                    id="select-proveedor"
                                                    required>
                                                <option value="">Seleccione un proveedor</option>
                                                @foreach($proveedores as $proveedor)
                                                    <option value="{{ $proveedor->id }}">{{ $proveedor->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-calendar text-primary"></i>
                                                Fecha de Compra
                                                <span class="required-star">*</span>
                                            </label>
                                            <input type="date"
                                                   class="form-control form-control-modern"
                                                   name="fecha_compra"
                                                   id="fecha"
                                                   value="{{ date('Y-m-d') }}"
                                                   required>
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
                                    <i class="fas fa-plus-circle"></i>
                                    Agregar Productos
                                </h4>
                            </div>
                            <div class="form-card-body">
                                <div class="row align-items-end">
                                    <div class="col-md-4 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern" style="justify-content:space-between;">
                                                <span><i class="fas fa-box text-warning"></i> Producto <span class="required-star">*</span></span>
                                                <button type="button" id="btn-nuevo-producto" class="btn-nuevo-producto" disabled>
                                                    <i class="fas fa-plus"></i> Nuevo producto
                                                </button>
                                            </label>
                                            <select class="form-control form-control-modern select2"
                                                    id="select-producto"
                                                    disabled>
                                                <option value="">Seleccione proveedor primero</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-sort-numeric-up text-info"></i>
                                                Cantidad
                                                <span class="required-star">*</span>
                                            </label>
                                            <input type="number"
                                                   class="form-control form-control-modern"
                                                   id="cantidad"
                                                   min="1"
                                                   step="1"
                                                   value="1">
                                        </div>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-dollar-sign text-success"></i>
                                                Precio Unitario
                                            </label>
                                            <div class="input-icon-wrapper">
                                                <span class="input-prefix">$</span>
                                                <input type="number"
                                                       class="form-control form-control-modern with-prefix"
                                                       id="precio-unitario"
                                                       step="0.01"
                                                       min="0">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-calculator text-danger"></i>
                                                Subtotal
                                            </label>
                                            <div class="input-icon-wrapper">
                                                <span class="input-prefix">$</span>
                                                <input type="text"
                                                       class="form-control form-control-modern with-prefix"
                                                       id="subtotal"
                                                       readonly
                                                       style="background:#f8f9fa;">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <button type="button"
                                                class="btn-agregar-modern"
                                                id="btn-agregar-detalle">
                                            <i class="fas fa-plus"></i>
                                            Agregar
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
                                    Detalle de la Compra
                                </h4>
                            </div>
                            <div class="form-card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-compra mb-0" id="tabla-detalles">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Producto</th>
                                                <th>Cantidad</th>
                                                <th>Precio Unitario</th>
                                                <th>Descuento <i class="fas fa-info-circle desc-help" data-toggle="tooltip" data-placement="top" title="Aplica sobre esta línea únicamente, antes de calcular la base gravable y el IVA"></i></th>
                                                <th>Subtotal</th>
                                                <th>Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody id="detalles-body">
                                            <tr id="fila-vacia">
                                                <td colspan="7" class="text-center py-4 empty-row">
                                                    <i class="fas fa-shopping-basket"></i>
                                                    <p>No hay productos agregados</p>
                                                    <small>Seleccione un proveedor y agregue productos</small>
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr class="total-row total-row-descuento">
<td colspan="4" class="text-right total-label">
    <strong>Descuento General <i class="fas fa-info-circle desc-help" data-toggle="tooltip" data-placement="top" title="Aplica sobre el total de todas las líneas (no por línea)"></i></strong>
    <small>Se reparte proporcionalmente entre las líneas</small>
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
                                                <td colspan="3" class="total-val total-val-neg"><span id="sn-descuento">0,00</span></td>
                                            </tr>
                                            <tr class="total-row total-row-breakdown">
                                                <td colspan="4" class="text-right total-label">Base Gravable</td>
                                                <td colspan="3" class="total-val"><span id="sn-base">0,00</span></td>
                                            </tr>
                                            <tr class="total-row total-row-breakdown">
                                                <td colspan="4" class="text-right total-label">IVA (19%)</td>
                                                <td colspan="3" class="total-val"><span id="sn-iva">0,00</span></td>
                                            </tr>
                                            <tr class="total-row total-row-final">
                                                <td colspan="4" class="text-right">
                                                    <strong>TOTAL COMPRA:</strong>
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
                                            <span class="modalidad-desc">Se registra pendiente de pago; se abona posteriormente.</span>
                                        </span>
                                    </button>
                                    <button type="button" class="modalidad-btn modalidad-contado" id="opt-contado"
                                            onclick="seleccionarModalidad('contado')">
                                        <span class="modalidad-icon"><i class="fas fa-money-bill-wave"></i></span>
                                        <span class="modalidad-info">
                                            <span class="modalidad-nombre">
                                                Contado <span class="modalidad-check"><i class="fas fa-check"></i></span>
                                            </span>
                                            <span class="modalidad-desc">Deja la compra pagada de inmediato (saldo pendiente $0).</span>
                                        </span>
                                    </button>
                                </div>
                                <small class="modalidad-hint">
                                    <i class="fas fa-info-circle"></i>
                                    Seleccione cómo se administrará el pago de esta compra.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Botones --}}
                <div class="row mt-4 mb-4">
                    <div class="col-12">
                        <div class="action-buttons-container">
                            <button type="submit" class="btn-save-modern">
                                <i class="fas fa-save"></i>
                                <span>Registrar Compra</span>
                            </button>
                            <a href="{{ route('compras.index') }}" class="btn-cancel-modern">
                                <i class="fas fa-times"></i>
                                <span>Cancelar</span>
                            </a>
                        </div>
                    </div>
                </div>

            </form>

</div>
</div>

{{-- Modal: Nuevo Producto Rápido --}}
<div class="modal fade" id="modalNuevoProducto" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content np-modal-content">
            <div class="np-modal-header">
                <div class="np-modal-icon"><i class="fas fa-box-open"></i></div>
                <div>
                    <h5 class="np-modal-title">Nuevo Producto</h5>
                    <p class="np-modal-sub">El precio de compra se asignará desde esta compra</p>
                </div>
                <button type="button" class="np-modal-close" data-dismiss="modal"><i class="fas fa-times"></i></button>
            </div>
            <div class="np-modal-body">
                <div id="np-error" class="np-error-box" style="display:none;"></div>
                <div class="np-field">
                    <label class="np-label">Nombre del producto <span style="color:#e74c3c">*</span></label>
                    <input type="text" id="np-nombre" class="np-input" placeholder="Ej: Whey Protein 2kg">
                </div>
                <div class="np-row">
                    <div class="np-field">
                        <label class="np-label">Precio venta 1 <span style="color:#e74c3c">*</span></label>
                        <div class="np-input-wrap"><span class="np-prefix">$</span><input type="number" id="np-pv1" class="np-input np-with-prefix" min="0" placeholder="0"></div>
                    </div>
                    <div class="np-field">
                        <label class="np-label">Precio venta 2</label>
                        <div class="np-input-wrap"><span class="np-prefix">$</span><input type="number" id="np-pv2" class="np-input np-with-prefix" min="0" placeholder="0"></div>
                    </div>
                </div>
                <div class="np-row">
                    <div class="np-field">
                        <label class="np-label">Precio venta 3</label>
                        <div class="np-input-wrap"><span class="np-prefix">$</span><input type="number" id="np-pv3" class="np-input np-with-prefix" min="0" placeholder="0"></div>
                    </div>
                    <div class="np-field">
                        <label class="np-label">Stock mínimo <span style="color:#e74c3c">*</span></label>
                        <input type="number" id="np-stock-min" class="np-input" min="0" value="0" placeholder="0">
                    </div>
                </div>
                <div class="np-field">
                    <label class="np-label">Cantidad a ingresar (stock inicial) <span style="color:#e74c3c">*</span></label>
                    <input type="number" id="np-cantidad" class="np-input" min="1" value="1" placeholder="0">
                    <small class="np-hint">Se guardará como stock inicial del producto y quedará registrada en el detalle de esta compra.</small>
                </div>
            </div>
            <div class="np-modal-footer">
                <button type="button" class="np-btn-cancel" data-dismiss="modal">Cancelar</button>
                <button type="button" id="np-btn-guardar" class="np-btn-confirm">
                    <i class="fas fa-save"></i> Guardar producto
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.form-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.08);
    overflow: hidden;
    margin-bottom: 0;
}

.form-card-header {
    background: #1a1d23;
    padding: 1.25rem 1.5rem;
    border-bottom: 2px solid #cfa63b;
}
.form-card-title { color: white; font-size: 1.2rem; font-weight: 700; margin: 0; display: flex; align-items: center; gap: .1rem; }
.form-card-title i { color: #cfa63b; margin-right: 0.5rem; }
.form-card-body { padding: 2rem 1.5rem; }
.form-card-body.p-0 { padding: 0; }

.form-label-modern {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.required-star { color: #e74c3c; font-weight: 700; }

.form-control-modern {
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.72rem 1rem;
    font-size: 0.92rem;
    transition: border-color 0.2s ease;
    width: 100%;
    min-height: 46px;
    color: #2c3e50;
}
.form-control-modern:focus {
    border-color: #94a3b8;
    box-shadow: 0 0 0 3px rgba(148,163,184,0.15);
    outline: none;
}
input.form-control-modern[readonly] { background: #f8f9fa; cursor: not-allowed; }
select.form-control-modern { cursor: pointer; }
.form-control-modern:disabled { background: #f8f9fa; cursor: not-allowed; }

/* Select2 */
.select2-container .select2-selection--single { height: 46px !important; border: 2px solid #e2e8f0 !important; border-radius: 8px !important; display: flex; align-items: center; }
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 46px !important; padding: 0 1rem !important; font-size: 0.92rem; color: #2c3e50; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 44px !important; right: 8px !important; }
.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--single { border-color: #94a3b8 !important; box-shadow: 0 0 0 3px rgba(148,163,184,0.15) !important; outline: none !important; }
.select2-container--default .select2-results__option--highlighted { background-color: #f1f5f9 !important; color: #2c3e50 !important; }
.select2-dropdown { border: 1px solid #e2e8f0 !important; border-radius: 8px !important; margin-top: 3px; box-shadow: 0 8px 24px rgba(0,0,0,.1) !important; }
.select2-search--dropdown .select2-search__field { border: 1.5px solid #e2e8f0; border-radius: 6px; padding: .4rem .7rem; font-size: .88rem; outline: none; }
.select2-search--dropdown .select2-search__field:focus { border-color: #94a3b8; }

.input-icon-wrapper { position: relative; }
.input-prefix {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    font-weight: 600;
    z-index: 1;
    pointer-events: none;
}
.form-control-modern.with-prefix { padding-left: 2rem; }

.btn-agregar-modern {
    background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%);
    border: none;
    color: white;
    padding: 0.6rem 1.2rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
    width: 100%;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(207,166,59,0.3);
}
.btn-agregar-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(207,166,59,0.4);
}
.btn-agregar-modern.btn-editar-mode {
    background: #1a1d23;
    box-shadow: 0 4px 15px rgba(26,29,35,0.3);
}
.btn-agregar-modern.btn-editar-mode:hover {
    box-shadow: 0 6px 20px rgba(26,29,35,0.4);
}

.table-compra { width: 100%; border-collapse: collapse; }
.table-compra thead tr { background: #1a1d23; }
.table-compra thead th {
    padding: 0.9rem 1rem;
    color: #fff;
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    border: none;
    text-align: center;
}
.table-compra thead th:nth-child(2) { text-align: left; }
.table-compra thead th:nth-child(3),
.table-compra thead th:nth-child(4),
.table-compra thead th:nth-child(6) { text-align: right; }

.table-compra tbody tr:nth-child(odd)  { background: #fff; }
.table-compra tbody tr:nth-child(even) { background: #f9fafb; }
.table-compra tbody tr { transition: background 0.2s; }
.table-compra tbody tr:hover { background: #fdf6e3; }

.table-compra tbody td {
    padding: 0.85rem 1rem;
    font-size: 0.9rem;
    color: #334155;
    border-bottom: 1px solid #eef1f5;
    vertical-align: middle;
    text-align: center;
}
.table-compra tbody td:nth-child(2) { text-align: left; font-weight: 600; color: #0f172a; }
.table-compra tbody td:nth-child(3),
.table-compra tbody td:nth-child(4),
.table-compra tbody td:nth-child(6) { text-align: right; font-variant-numeric: tabular-nums; }

.empty-row { color: #aaa; }
.empty-row i { font-size: 2.5rem; display: block; margin-bottom: 0.5rem; color: #dee2e6; }
.empty-row p { font-size: 1rem; font-weight: 600; color: #6c757d; margin-bottom: 0.2rem; }
.empty-row small { font-size: 0.85rem; }

.row-num {
    display: inline-block;
    width: 24px; height: 24px;
    background: #eef2f7;
    color: #475569;
    border: 1px solid #dbe2ea;
    border-radius: 50%;
    line-height: 22px;
    text-align: center;
    font-size: 0.75rem;
    font-weight: 700;
}

.total-row { background: #f8fafc !important; }
.total-row td { padding: 0.85rem 1rem; border-top: 1px solid #e9edf2 !important; font-size: 0.95rem; }
.total-badge {
    background: linear-gradient(135deg, #1a1d23 0%, #1f2b36 100%);
    color: #fff;
    padding: 0.7rem 1.6rem;
    border-radius: 10px;
    font-size: 1.35rem;
    font-weight: 800;
    display: inline-block;
    letter-spacing: 0.5px;
    box-shadow: 0 6px 18px rgba(31,43,54,0.25);
}
.total-badge #total-general { color: #cfa63b; }

.action-buttons-container {
    background: white;
    padding: 1.5rem;
    border-radius: 15px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.08);
    display: flex;
    gap: 1rem;
    justify-content: center;
}
.btn-save-modern {
    background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
    border: none;
    color: white;
    padding: 0.8rem 2.5rem;
    border-radius: 10px;
    font-weight: 700;
    font-size: 1rem;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(39,174,96,0.3);
}
.btn-save-modern:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(39,174,96,0.4);
    color: white;
}
.btn-cancel-modern {
    background: white;
    border: 2px solid #e9ecef;
    color: #495057;
    padding: 0.8rem 2.5rem;
    border-radius: 10px;
    font-weight: 700;
    font-size: 1rem;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
}
.btn-cancel-modern:hover {
    background: #e74c3c;
    border-color: #e74c3c;
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(231,76,60,0.3);
    text-decoration: none;
}

/* ── Modalidad de pago (contado / crédito) ── */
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
.modalidad-btn:not(.active):hover {
    border-color:#cfa63b; background:#fffdf5;
    transform:translateY(-1px); box-shadow:0 6px 16px rgba(207,166,59,.12);
}
.modalidad-btn:not(.active):hover .modalidad-icon { border-color:#e6c66f; color:#b8942e; background:#fff8e7; }
.modalidad-btn.active {
    border-color:#1a1d23; background:#1a1d23;
    box-shadow:0 8px 20px rgba(26,29,35,.22);
}
.modalidad-btn.active .modalidad-icon { background:rgba(207,166,59,.15); border-color:rgba(207,166,59,.45); color:#cfa63b; }
.modalidad-btn.active .modalidad-nombre { color:#fff; }
.modalidad-btn.active .modalidad-desc { color:rgba(255,255,255,.56); }
.modalidad-btn.active .modalidad-check { opacity:1; transform:scale(1); }
.modalidad-hint { display:flex; align-items:center; gap:.45rem; margin-top:.9rem; font-size:.76rem; color:#9ca3af; }
.modalidad-hint i { color:#cfa63b; }

/* ── Ayuda de columnas (tooltips) ── */
.desc-help { cursor:help; color:#94a3b8; font-size:.75rem; vertical-align:middle; margin-left:.1rem; }
.desc-help:hover { color:#cfa63b; }
.table-compra thead .desc-help { color:#cfa63b; }

/* ── Fila en edición resaltada ── */
.fila-editando {
    background:#fdf6e9 !important;
    box-shadow:inset 3px 0 0 #cfa63b;
}
.fila-editando td { border-color:#f0d9a8 !important; }
.table-compra tbody tr.fila-editando:hover { background:#fdf6e9 !important; }

@media (max-width: 768px) {
    .page-header-card { padding: 1.5rem; }
    .page-title { font-size: 1.4rem; }
    .btn-back { width: 100%; justify-content: center; margin-top: 1rem; }
    .form-card-body { padding: 1.5rem 1rem; }
    .action-buttons-container { flex-direction: column; }
    .btn-save-modern, .btn-cancel-modern { width: 100%; justify-content: center; }
    .btn-agregar-modern { margin-top: 0.5rem; }
    .modalidad-toggle { grid-template-columns: 1fr; }
}

/* ── Botón nuevo producto ── */
.btn-nuevo-producto {
    background: rgba(207,166,59,.12); border: 1.5px solid rgba(207,166,59,.4);
    color: #b8942e; border-radius: 6px; padding: .15rem .6rem;
    font-size: .72rem; font-weight: 700; cursor: pointer; transition: all .2s;
    display: inline-flex; align-items: center; gap: .3rem;
}
.btn-nuevo-producto:hover:not(:disabled) { background: #cfa63b; color: white; border-color: #cfa63b; }
.btn-nuevo-producto:disabled { opacity: .4; cursor: not-allowed; }

/* ── Botón Editar línea ── */
.btn-row-accion {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    border: none;
    color: #fff;
    border-radius: 7px;
    font-size: 0.78rem;
    font-weight: 700;
    padding: 0.42rem 0.85rem;
    cursor: pointer;
    transition: all 0.18s ease;
    margin: 0 0.15rem;
    min-height: 34px;
    line-height: 1;
    white-space: nowrap;
}
.btn-row-accion i { font-size: 0.9rem; }
.btn-editar-fila { background: #1a1d23; }
.btn-editar-fila:hover { background: #1f2b36; transform: translateY(-1px); box-shadow: 0 3px 8px rgba(26,29,35,.3); }
.btn-eliminar-fila { background: #e0402f; width: auto; height: auto; }
.btn-eliminar-fila:hover { background: #c0392b; transform: translateY(-1px); box-shadow: 0 3px 8px rgba(231,76,60,.3); }
.table-compra tbody td:nth-child(7) { white-space: nowrap; }

/* ── Descuento por línea ── */
.desc-celda {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    min-width: 0;
}
.desc-linea-controls {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    justify-content: center;
}
.desc-linea-controls select {
    width: 110px;
    min-height: 34px;
    padding: 0.3rem 0.5rem;
    border: 2px solid #e2e8f0;
    border-radius: 6px;
    font-size: 0.8rem;
    color: #2c3e50;
}
.desc-linea-controls input {
    width: 90px;
    min-height: 34px;
    padding: 0.3rem 0.5rem;
    border: 2px solid #e2e8f0;
    border-radius: 6px;
    font-size: 0.8rem;
    color: #2c3e50;
}
.desc-linea-controls select:focus,
.desc-linea-controls input:focus {
    border-color: #cfa63b;
    outline: none;
    box-shadow: 0 0 0 3px rgba(207,166,59,0.12);
}
.desc-porcentaje-sufijo { font-size: 0.8rem; color: #6c757d; font-weight: 600; }

/* ── Descuento general + resumen ── */
.total-row-descuento {
    background: #fdf6e9 !important;
    border-top: 2px solid #f0d9a8 !important;
}
.total-row-descuento > td { padding: 1rem !important; }
.total-label { font-size: 0.9rem; color: #1e293b; font-weight: 600; }
.total-label small { display: block; font-size: 0.72rem; color: #94a3b8; font-weight: 400; margin-top: 0.1rem; }
.descuento-general-controls { display: flex; align-items: center; gap: 0.5rem; justify-content: flex-end; }
.descuento-general-controls .desc-celda { min-height: 38px; }
.descuento-general-controls select { width: 170px; }
.descuento-general-controls input { width: 130px; text-align: right; }

.total-row-breakdown { background: #fff !important; }
.total-row-breakdown > td { padding: 0.6rem 1.2rem !important; border-top: 0 !important; }
.total-row-breakdown .total-label { color: #64748b; font-size: 0.85rem; font-weight: 600; }
.total-row-breakdown .total-val {
    font-weight: 700;
    color: #0f172a;
    text-align: right;
    font-size: 0.98rem;
    font-variant-numeric: tabular-nums;
}
.total-val-neg { color: #b91c1c !important; }

.total-row-final {
    background: #f1f5f9 !important;
}
.total-row-final > td { padding: 1.2rem 1.2rem !important; border-top: 2px solid #cbd5e1 !important; }
.total-row-final .total-label {
    font-size: 1.05rem;
    color: #1e293b;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ── Modal nuevo producto ── */
.np-modal-content { border: none; border-radius: 16px; overflow: hidden; box-shadow: 0 24px 64px rgba(0,0,0,.2); }
.np-modal-header { background: #1a1d23; display: flex; align-items: center; gap: 1rem; padding: 1.25rem 1.5rem; position: relative; border-bottom: 2px solid #cfa63b; }
.np-modal-icon { width: 40px; height: 40px; border-radius: 10px; background: rgba(207,166,59,.15); border: 1px solid rgba(207,166,59,.3); display: flex; align-items: center; justify-content: center; color: #cfa63b; font-size: 1.1rem; flex-shrink: 0; }
.np-modal-title { color: #fff; font-weight: 700; font-size: .95rem; margin: 0; }
.np-modal-sub { color: #9ca3af; font-size: .78rem; margin: 0; }
.np-modal-close { position: absolute; right: 1.25rem; top: 50%; transform: translateY(-50%); background: rgba(255,255,255,.08); border: none; color: #9ca3af; width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all .2s; }
.np-modal-close:hover { background: rgba(231,76,60,.2); color: #e74c3c; }
.np-modal-body { padding: 1.35rem 1.5rem; }
.np-error-box { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 8px; padding: .6rem 1rem; font-size: .83rem; margin-bottom: 1rem; }
.np-row { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
.np-field { margin-bottom: .85rem; }
.np-label { font-size: .72rem; font-weight: 700; color: #374151; text-transform: uppercase; letter-spacing: .5px; display: block; margin-bottom: .3rem; }
.np-input { width: 100%; padding: .6rem .9rem; border: 2px solid #e9ecef; border-radius: 8px; font-size: .88rem; color: #111827; outline: none; transition: border-color .2s; }
.np-input:focus { border-color: #cfa63b; box-shadow: 0 0 0 3px rgba(207,166,59,.1); }
.np-hint { display: block; font-size: .72rem; color: #9ca3af; margin-top: .3rem; }
.np-input-wrap { position: relative; }
.np-prefix { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #6b7280; font-weight: 700; font-size: .88rem; pointer-events: none; }
.np-with-prefix { padding-left: 1.8rem; }
.np-modal-footer { padding: .9rem 1.5rem; border-top: 1px solid #f0f0f0; display: flex; gap: .6rem; justify-content: flex-end; background: #fafafa; }
.np-btn-cancel { background: white; border: 1.5px solid #e9ecef; color: #6b7280; padding: .55rem 1.2rem; border-radius: 8px; font-weight: 600; font-size: .85rem; cursor: pointer; transition: all .2s; }
.np-btn-cancel:hover { border-color: #9ca3af; color: #374151; }
.np-btn-confirm { background: linear-gradient(135deg,#cfa63b,#e0bf6b); border: none; color: white; padding: .55rem 1.4rem; border-radius: 8px; font-weight: 700; font-size: .85rem; cursor: pointer; transition: all .2s; display: flex; align-items: center; gap: .4rem; box-shadow: 0 3px 10px rgba(207,166,59,.3); }
.np-btn-confirm:hover { transform: translateY(-1px); box-shadow: 0 5px 14px rgba(207,166,59,.4); }
.np-btn-confirm:disabled { opacity: .6; cursor: not-allowed; transform: none; }
</style>
@endsection

@push('scripts')
<script src="{{ asset('backend/dist/js/compra.js') }}?v={{ filemtime(public_path('backend/dist/js/compra.js')) }}"></script>
<script>
$(function () {
    $('[data-toggle="tooltip"]').tooltip({ trigger: 'hover focus' });
});
function seleccionarModalidad(valor) {
    document.getElementById('modalidad_pago').value = valor;
    var optCredito = document.getElementById('opt-credito');
    var optContado = document.getElementById('opt-contado');
    if (optCredito) optCredito.classList.toggle('active', valor === 'credito');
    if (optContado) optContado.classList.toggle('active', valor === 'contado');
}
</script>

{{-- Los mensajes success/error los muestra layouts.partial.msg (incluido arriba). --}}
@endpush
