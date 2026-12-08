@extends('layouts.app')

@section('title', 'Editar Producto')

@section('content')
<div class="content-wrapper">

    <div class="content-header">
        <div class="container-fluid">
            <div class="page-header-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="page-title">
                            <i class="fas fa-edit"></i>
                            Editar Producto
                        </h1>
                        <p class="page-subtitle">
                            Modifica la información del producto #{{ str_pad($producto->id, 4, '0', STR_PAD_LEFT) }}
                        </p>
                    </div>
                    <div class="col-md-4 text-right">
                        <a href="{{ route('productos.index') }}" class="btn-back">
                            <i class="fas fa-arrow-left"></i>
                            <span>Volver al Listado</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    <section class="content">
        <div class="container-fluid">
            <form action="{{ route('productos.update', $producto) }}" method="POST">
                @csrf
                @method('PUT')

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
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-tag text-primary"></i>
                                                Nombre del Producto
                                                <span class="required-star">*</span>
                                            </label>
                                            <input type="text"
                                                   name="nombre"
                                                   class="form-control form-control-modern @error('nombre') is-invalid @enderror"
                                                   value="{{ old('nombre', $producto->nombre) }}"
                                                   placeholder="Ej: Whey Protein 1kg"
                                                   required>
                                            @error('nombre')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-truck text-success"></i>
                                                Proveedor
                                                <span class="required-star">*</span>
                                            </label>
                                            <select class="form-control form-control-modern select2 @error('proveedor_id') is-invalid @enderror"
                                                    name="proveedor_id"
                                                    id="select-proveedor"
                                                    required>
                                                <option value="">Seleccione un proveedor</option>
                                                @foreach($proveedores as $proveedor)
                                                    <option value="{{ $proveedor->id }}"
                                                            {{ old('proveedor_id', $producto->proveedor_id) == $proveedor->id ? 'selected' : '' }}>
                                                        {{ $proveedor->nombre }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('proveedor_id')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Precios --}}
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="form-card">
                            <div class="form-card-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                                <h4 class="form-card-title">
                                    <i class="fas fa-coins"></i>
                                    Información de Precios
                                </h4>
                                <span class="cop-badge"><i class="fas fa-map-marker-alt"></i> Pesos Colombianos (COP)</span>
                            </div>
                            <div class="form-card-body">
                                <div class="row">

                                    {{-- Precio Compra --}}
                                    <div class="col-md-3 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-shopping-cart text-danger"></i>
                                                Precio Compra
                                            </label>
                                            <div class="stock-readonly-box">
                                                <span class="stock-readonly-value">${{ number_format((int) $producto->precio_compra, 0, ',', '.') }}</span>
                                                <span class="stock-readonly-badge"><i class="fas fa-lock"></i> Solo lectura</span>
                                            </div>
                                            <small class="stock-readonly-hint">Se actualiza automáticamente al registrar una compra.</small>
                                        </div>
                                    </div>

                                    {{-- Precio Venta 1 --}}
                                    <div class="col-md-3 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-tag text-success"></i>
                                                Precio Venta 1
                                                <span class="required-star">*</span>
                                            </label>
                                            <div class="input-icon-wrapper">
                                                <span class="input-prefix">$</span>
                                                <input type="text"
                                                       name="precio_venta1"
                                                       class="form-control form-control-modern with-prefix precio-input @error('precio_venta1') is-invalid @enderror"
                                                       value="{{ old('precio_venta1', (int) $producto->precio_venta1) }}"
                                                       placeholder="0"
                                                       required>
                                            </div>
                                            @error('precio_venta1')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Precio Venta 2 --}}
                                    <div class="col-md-3 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-tags text-info"></i>
                                                Precio Venta 2
                                            </label>
                                            <div class="input-icon-wrapper">
                                                <span class="input-prefix">$</span>
                                                <input type="text"
                                                       name="precio_venta2"
                                                       class="form-control form-control-modern with-prefix precio-input @error('precio_venta2') is-invalid @enderror"
                                                       value="{{ old('precio_venta2', $producto->precio_venta2 ? (int) $producto->precio_venta2 : '') }}"
                                                       placeholder="0">
                                            </div>
                                            @error('precio_venta2')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Precio Venta 3 --}}
                                    <div class="col-md-3 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-tags text-warning"></i>
                                                Precio Venta 3
                                            </label>
                                            <div class="input-icon-wrapper">
                                                <span class="input-prefix">$</span>
                                                <input type="text"
                                                       name="precio_venta3"
                                                       class="form-control form-control-modern with-prefix precio-input @error('precio_venta3') is-invalid @enderror"
                                                       value="{{ old('precio_venta3', $producto->precio_venta3 ? (int) $producto->precio_venta3 : '') }}"
                                                       placeholder="0">
                                            </div>
                                            @error('precio_venta3')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Inventario --}}
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="form-card">
                            <div class="form-card-header">
                                <h4 class="form-card-title">
                                    <i class="fas fa-boxes"></i>
                                    Inventario y Estado
                                </h4>
                            </div>
                            <div class="form-card-body">
                                <div class="row">

                                    <div class="col-md-4 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-cubes text-primary"></i>
                                                Stock Actual
                                            </label>
                                            {{-- Solo lectura: cambia con compras, ventas, anulaciones o un ajuste de inventario (queda en el kardex). --}}
                                            <input type="number"
                                                   class="form-control form-control-modern"
                                                   value="{{ $producto->stockActual }}"
                                                   readonly
                                                   disabled>
                                            <small class="stock-readonly-hint">
                                                Lo actualizan las facturas y compras.
                                                @if(auth()->user()->esAdmin())
                                                    Para corregirlo use <a href="#ajuste-stock">Ajuste de inventario</a>.
                                                @endif
                                            </small>
                                        </div>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-layer-group text-warning"></i>
                                                Stock Mínimo
                                                <span class="required-star">*</span>
                                            </label>
                                            <input type="number"
                                                   name="stockMinimo"
                                                   class="form-control form-control-modern @error('stockMinimo') is-invalid @enderror"
                                                   value="{{ old('stockMinimo', $producto->stockMinimo) }}"
                                                   placeholder="10"
                                                   min="0"
                                                   required>
                                            @error('stockMinimo')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-toggle-on text-success"></i>
                                                Estado
                                                <span class="required-star">*</span>
                                            </label>
                                            <select name="estado"
                                                    class="form-control form-control-modern @error('estado') is-invalid @enderror"
                                                    required>
                                                <option value="1" {{ old('estado', $producto->estado) == 1 ? 'selected' : '' }}>Activo</option>
                                                <option value="0" {{ old('estado', $producto->estado) == 0 ? 'selected' : '' }}>Inactivo</option>
                                            </select>
                                            @error('estado')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                </div>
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
                                <span>Guardar Cambios</span>
                            </button>
                            <a href="{{ route('productos.index') }}" class="btn-cancel-modern">
                                <i class="fas fa-times"></i>
                                <span>Cancelar</span>
                            </a>
                        </div>
                    </div>
                </div>

            </form>

            {{-- Ajuste de inventario: formulario aparte, solo administradores. --}}
            @if(auth()->user()->esAdmin())
            <div class="row mb-4" id="ajuste-stock">
                <div class="col-12">
                    <div class="form-card">
                        <div class="form-card-header">
                            <h4 class="form-card-title">
                                <i class="fas fa-balance-scale"></i>
                                Ajuste de inventario
                            </h4>
                        </div>
                        <div class="form-card-body">
                            <form action="{{ route('productos.ajustarStock', $producto) }}" method="POST"
                                  onsubmit="return confirm('¿Ajustar el stock de {{ $producto->stockActual }} al valor indicado? Quedará registrado en el kardex.')">
                                @csrf
                                <div class="row align-items-end">
                                    <div class="col-md-3 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-cubes text-primary"></i>
                                                Stock real
                                                <span class="required-star">*</span>
                                            </label>
                                            <input type="number"
                                                   name="nuevo_stock"
                                                   class="form-control form-control-modern @error('nuevo_stock') is-invalid @enderror"
                                                   value="{{ old('nuevo_stock', $producto->stockActual) }}"
                                                   min="0"
                                                   step="1"
                                                   required>
                                            @error('nuevo_stock')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-comment-alt text-warning"></i>
                                                Motivo
                                                <span class="required-star">*</span>
                                            </label>
                                            <input type="text"
                                                   name="motivo"
                                                   class="form-control form-control-modern @error('motivo') is-invalid @enderror"
                                                   value="{{ old('motivo') }}"
                                                   placeholder="Ej.: conteo físico, producto dañado"
                                                   minlength="3"
                                                   maxlength="200"
                                                   required>
                                            @error('motivo')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <button type="submit" class="btn-save-modern w-100">
                                            <i class="fas fa-check"></i>
                                            <span>Ajustar stock</span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </section>
</div>

<style>
.form-card {
    background: white;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05);
    overflow: hidden;
    margin-bottom: 0;
    animation: fadeIn 0.4s ease-out backwards;
}
.form-card:nth-child(1) { animation-delay: 0.05s; }
.form-card:nth-child(2) { animation-delay: 0.12s; }
.form-card:nth-child(3) { animation-delay: 0.2s; }

.form-card-header {
    background: #fff;
    border-bottom: 2px solid #f3f4f6;
    border-left: 4px solid #cfa63b;
    padding: 1.1rem 1.5rem;
}
.form-card-title { color: #111827; font-size: 1rem; font-weight: 700; margin: 0; display: flex; align-items: center; }
.form-card-title i { color: #cfa63b; margin-right: 0.45rem; font-size: .9rem; }
.form-card-body { padding: 1.75rem 1.5rem; }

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
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 0.6rem 1rem;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    width: 100%;
}
.form-control-modern:focus {
    border-color: #cfa63b;
    box-shadow: 0 0 0 0.2rem rgba(207,166,59,0.15);
    outline: none;
}
.form-control-modern.is-invalid { border-color: #e74c3c; }
.error-text { display: block; color: #e74c3c; font-size: 0.85rem; margin-top: 0.4rem; }

.input-icon-wrapper { position: relative; }
.input-prefix {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #cfa63b;
    font-weight: 700;
    z-index: 1;
    pointer-events: none;
    font-size: .9rem;
}
.cop-badge {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    background: rgba(207,166,59,.1);
    color: #b8942e;
    border: 1px solid rgba(207,166,59,.3);
    border-radius: 20px;
    padding: .25rem .75rem;
    font-size: .78rem;
    font-weight: 600;
}
.form-control-modern.with-prefix { padding-left: 2rem; }

.stock-readonly-box {
    display: flex; align-items: center; justify-content: space-between;
    background: #f8f9fa; border: 2px solid #e9ecef; border-radius: 8px;
    padding: 0.6rem 1rem;
}
.stock-readonly-value { font-size: 1.1rem; font-weight: 700; color: #111827; }
.stock-readonly-badge { font-size: .72rem; font-weight: 600; color: #6b7280; background: #e9ecef; border-radius: 20px; padding: .2rem .6rem; display:flex; align-items:center; gap:.3rem; }
.stock-readonly-hint { font-size: .75rem; color: #9ca3af; margin-top: .35rem; display: block; }

.action-buttons-container {
    background: white;
    padding: 1.25rem 1.5rem;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05);
    display: flex;
    gap: 0.75rem;
    justify-content: center;
}
.btn-save-modern {
    background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%);
    border: none;
    color: white;
    padding: 0.75rem 2.25rem;
    border-radius: 10px;
    font-weight: 700;
    font-size: .9rem;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(207,166,59,0.3);
}
.btn-save-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(207,166,59,0.4);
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

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}

@media (max-width: 768px) {
    .btn-back { width: 100%; justify-content: center; margin-top: 1rem; }
    .form-card-body { padding: 1.5rem 1rem; }
    .action-buttons-container { flex-direction: column; }
    .btn-save-modern, .btn-cancel-modern { width: 100%; justify-content: center; }
}
</style>

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#select-proveedor').select2({
        theme: 'bootstrap4',
        placeholder: 'Seleccione un proveedor',
        allowClear: true
    });
    // Formatear valores existentes al cargar
    $('.precio-input').each(function() {
        var raw = String($(this).val()).replace(/\D/g, '');
        if (raw) $(this).val(parseInt(raw, 10).toLocaleString('es-CO'));
    });
    $('.precio-input').on('input', function() {
        var raw = $(this).val().replace(/\D/g, '');
        $(this).val(raw ? parseInt(raw, 10).toLocaleString('es-CO') : '');
    });
    $('form').on('submit', function() {
        $('.precio-input').each(function() {
            $(this).val($(this).val().replace(/\./g, '').replace(/,/g, '').replace(/\D/g, ''));
        });
    });
});
</script>
@endpush
