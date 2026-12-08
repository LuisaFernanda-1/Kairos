@extends('layouts.app')

@section('title', 'Listado de Productos')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title"><i class="fas fa-boxes"></i> Gestión de Productos</h1>
                <p class="page-subtitle">Administra el inventario y catálogo de productos</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ route('home') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                    <a href="{{ route('productos.create') }}" class="btn-primary-custom">
                        <i class="fas fa-plus-circle"></i><span>Nuevo Producto</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    {{-- KPI Cards --}}
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-blue">
                <div class="stat-mini-icon"><i class="fas fa-box"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $indicadores['total'] }}</h3>
                    <p>Total Productos</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $indicadores['activos'] }}</h3>
                    <p>Activos</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $indicadores['stockBajo'] }}</h3>
                    <p>Stock Bajo</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-purple">
                <div class="stat-mini-icon"><i class="fas fa-ban"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $indicadores['inactivos'] }}</h3>
                    <p>Inactivos</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Productos</h4>
            @include('partials.botones-exportar')
        </div>

        {{-- Filtros: se aplican en el servidor con la misma consulta que las exportaciones. --}}
        <form class="filter-bar" id="form-filtros" method="GET" action="{{ route('productos.index') }}">
            <div class="filter-group">
                <label for="f_q"><i class="fas fa-search"></i> Buscar</label>
                <input type="search" id="f_q" name="q" class="filter-input" maxlength="100"
                       placeholder="Producto o proveedor" value="{{ $filtros['q'] ?? '' }}">
            </div>
            <div class="filter-group">
                <label for="f_estado"><i class="fas fa-toggle-on"></i> Estado</label>
                <select id="f_estado" name="estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="activo" @selected(($filtros['estado'] ?? '') === 'activo')>Activos</option>
                    <option value="inactivo" @selected(($filtros['estado'] ?? '') === 'inactivo')>Inactivos</option>
                </select>
            </div>
            <label class="filter-check">
                <input type="checkbox" name="stock_bajo" value="1" @checked(! empty($filtros['stock_bajo']))> Solo stock bajo
            </label>
            <button type="submit" class="btn-filter-apply">
                <i class="fas fa-filter"></i> Filtrar
            </button>
            @if($filtros)
            <a href="{{ route('productos.index') }}" class="btn-filter-clear">
                <i class="fas fa-times"></i> Limpiar
            </a>
            @endif
        </form>

        <div class="data-card-body">
            <div class="table-responsive">
                <table id="example1" class="table table-productos w-100">
                    <thead>
                        <tr>
                            <th style="width:5%">  <div class="th-content"><i class="fas fa-hashtag"></i><span>ID</span></div></th>
                            <th style="width:18%"> <div class="th-content"><i class="fas fa-box"></i><span>Producto</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-dollar-sign"></i><span>Compra</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-tag"></i><span>Venta 1</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-tags"></i><span>Venta 2</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-tags"></i><span>Venta 3</span></div></th>
                            <th style="width:8%">  <div class="th-content"><i class="fas fa-cubes"></i><span>Stock</span></div></th>
                            <th style="width:7%">  <div class="th-content"><i class="fas fa-layer-group"></i><span>Mín</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-toggle-on"></i><span>Estado</span></div></th>
                            <th class="col-acciones" style="--acciones:3;"><div class="th-content"><i class="fas fa-cogs"></i><span>Acciones</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($productos as $producto)
                        <tr>
                            <td class="text-center">
                                <span class="id-badge">{{ $producto->id }}</span>
                            </td>
                            <td>
                                <div class="cell-name">
                                    <div class="cell-icon cell-icon-amber"><i class="fas fa-cube"></i></div>
                                    <span>{{ Str::limit($producto->nombre, 22) }}</span>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="precio precio-compra">${{ number_format($producto->precio_compra, 0, ',', '.') }}</span>
                            </td>
                            <td class="text-center">
                                <span class="precio precio-venta1">${{ number_format($producto->precio_venta1, 0, ',', '.') }}</span>
                            </td>
                            <td class="text-center">
                                @if($producto->precio_venta2)
                                    <span class="precio precio-venta2">${{ number_format($producto->precio_venta2, 0, ',', '.') }}</span>
                                @else
                                    <span class="dash-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($producto->precio_venta3)
                                    <span class="precio precio-venta3">${{ number_format($producto->precio_venta3, 0, ',', '.') }}</span>
                                @else
                                    <span class="dash-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="stock-wrap">
                                    <span class="stock-pill {{ $producto->stockActual <= $producto->stockMinimo ? 'stock-low' : 'stock-ok' }}">
                                        {{ $producto->stockActual }}
                                    </span>
                                    @if($producto->stockActual <= $producto->stockMinimo)
                                        <i class="fas fa-exclamation-triangle stock-warn-icon" title="Stock bajo"></i>
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="min-pill">{{ $producto->stockMinimo }}</span>
                            </td>
                            <td class="text-center">
                                <input data-type="producto"
                                       data-url="{{ route('cambioestadoproducto') }}"
                                       data-id="{{ $producto->id }}"
                                       class="toggle-class"
                                       type="checkbox"
                                       data-onstyle="success"
                                       data-offstyle="danger"
                                       data-on="Activo"
                                       data-off="Inactivo"
                                       data-size="xs"
                                       {{ $producto->estado ? 'checked' : '' }}
                                       {{ auth()->user()->esAdmin() ? '' : 'disabled' }}>
                            </td>
                            <td class="text-center col-acciones">
                                <div class="btn-group-modern">
                                    <a href="{{ route('productos.show', $producto) }}"
                                       class="btn-mini btn-ver" title="Ver detalle" data-toggle="tooltip">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('productos.edit', $producto) }}"
                                       class="btn-mini btn-editar" title="Editar" data-toggle="tooltip">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if(auth()->user()->esAdmin())
                                    <button type="button"
                                            class="btn-mini btn-eliminar"
                                            title="Eliminar" data-toggle="tooltip"
                                            onclick="confirmDelete({{ $producto->id }})">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    @else
                                    <span class="btn-mini btn-slot-vacio" aria-hidden="true"></span>
                                    @endif
                                </div>
                                <form id="delete-form-{{ $producto->id }}"
                                      action="{{ route('productos.destroy', $producto) }}"
                                      method="POST" style="display:none;">
                                    @csrf @method('DELETE')
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                {{-- Mensaje de tabla vacía: lo muestra DataTables (una fila con colspan rompe DataTables). --}}
                <div id="tabla-vacia" class="d-none">
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>No hay productos registrados</p>
                        <small>Comienza agregando tu primer producto</small>
                    </div>
                </div>
            </div>
        </div>

        @include('partials.paginacion', ['paginador' => $productos, 'sufijo' => $filtros ? ' que cumplen el filtro' : ''])
    </div>

</div>
</div>

<style>
/* ── Page-specific styles ── */
.cell-name { display: flex; align-items: center; gap: .55rem; overflow: hidden; }
.cell-name span { font-weight: 600; color: #111827; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .84rem; }
.cell-icon { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: .8rem; flex-shrink: 0; }
.cell-icon-amber { background: rgba(207,166,59,.12); color: #cfa63b; }
.precio { display: inline-block; padding: .2rem .52rem; border-radius: 6px; font-weight: 700; font-size: .71rem; color: white; white-space: nowrap; letter-spacing: .2px; }
.precio-compra { background: #ef4444; }
.precio-venta1 { background: #10b981; }
.precio-venta2 { background: #3b82f6; }
.precio-venta3 { background: #8b5cf6; }
.stock-wrap { display: flex; align-items: center; justify-content: center; gap: .3rem; }
.stock-pill { padding: .2rem .55rem; border-radius: 6px; font-weight: 700; font-size: .78rem; min-width: 36px; display: inline-block; text-align: center; }
.stock-ok  { background: #d1fae5; color: #065f46; }
.stock-low { background: #fee2e2; color: #991b1b; }
.stock-warn-icon { font-size: .72rem; color: #ef4444; }
.min-pill { background: #f3f4f6; color: #374151; padding: .2rem .55rem; border-radius: 6px; font-weight: 600; font-size: .78rem; display: inline-block; }
.dash-muted { color: #9ca3af; font-weight: 600; font-size: .85rem; }
.th-content { display: flex; align-items: center; justify-content: center; gap: .3rem; }

/* Animations */
@keyframes fadeUp { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:none; } }
.stat-card-mini { animation: fadeUp .45s ease backwards; }
.stat-card-mini:nth-child(1) { animation-delay:.04s; }
.stat-card-mini:nth-child(2) { animation-delay:.09s; }
.stat-card-mini:nth-child(3) { animation-delay:.14s; }
.stat-card-mini:nth-child(4) { animation-delay:.19s; }
.data-card { animation: fadeUp .45s .22s ease backwards; }
</style>

@endsection

@push('scripts')
<script>
var dtProductos;

$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#example1')) {
        $('#example1').DataTable().destroy();
    }

    // Paginación, filtros y búsqueda los hace el servidor (formulario de arriba).
    // DataTables solo da el estilo de la tabla.
    dtProductos = $('#example1').DataTable({
        responsive: false,
        autoWidth: false,
        searching: false,
        paging: false,
        info: false,
        ordering: false,
        language: {
            sZeroRecords: "No se encontraron resultados",
            sEmptyTable: $('#tabla-vacia').html()
        },
        drawCallback: function () {
            $('#example1 .toggle-class').each(function () {
                if (!$(this).data('bs.toggle')) { $(this).bootstrapToggle(); }
            });
        }
    });
});

function confirmDelete(id) {
    Swal.fire({
        title: '¿Eliminar producto?',
        text: 'Esta acción no se puede revertir.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then(result => {
        if (result.isConfirmed) {
            document.getElementById('delete-form-' + id).submit();
        }
    });
}
</script>
@include('partials.filtros-script')
@endpush
