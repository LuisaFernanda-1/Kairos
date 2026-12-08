@extends('layouts.app')

@section('title', 'Listado de Compras')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title"><i class="fas fa-shopping-cart"></i> Gestión de Compras</h1>
                <p class="page-subtitle">Administra y consulta todas las compras del sistema</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ route('home') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                    <a href="{{ route('compras.create') }}" class="btn-primary-custom">
                        <i class="fas fa-plus-circle"></i><span>Nueva Compra</span>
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
                <div class="stat-mini-icon"><i class="fas fa-shopping-bag"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $indicadores['total'] }}</h3>
                    <p>Total Compras</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $indicadores['pagadas'] }}</h3>
                    <p>Pagadas</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $indicadores['pendientes'] }}</h3>
                    <p>Pendientes</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-purple">
                <div class="stat-mini-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-mini-content">
                    <h3>${{ number_format($indicadores['monto'], 0, ',', '.') }}</h3>
                    <p>Total General</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Compras</h4>
            @include('partials.botones-exportar')
        </div>

        {{-- Filtros --}}
        {{-- Filtros: se aplican en el servidor con la misma consulta que las exportaciones. --}}
        <form class="filter-bar" id="form-filtros" method="GET" action="{{ route('compras.index') }}">
            <div class="filter-group">
                <label for="f_desde"><i class="fas fa-calendar-alt"></i> Desde</label>
                <input type="date" id="f_desde" name="desde" class="filter-input" value="{{ $filtros['desde'] ?? '' }}">
            </div>
            <div class="filter-group">
                <label for="f_hasta"><i class="fas fa-calendar-alt"></i> Hasta</label>
                <input type="date" id="f_hasta" name="hasta" class="filter-input" data-hasta="desde" value="{{ $filtros['hasta'] ?? '' }}">
            </div>
            <div class="filter-group">
                <label for="f_estado"><i class="fas fa-toggle-on"></i> Estado</label>
                <select id="f_estado" name="estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="pagada" @selected(($filtros['estado'] ?? '') === 'pagada')>Pagadas</option>
                    <option value="parcial" @selected(($filtros['estado'] ?? '') === 'parcial')>Parciales</option>
                    <option value="pendiente" @selected(($filtros['estado'] ?? '') === 'pendiente')>Pendientes</option>
                    <option value="anulada" @selected(($filtros['estado'] ?? '') === 'anulada')>Anuladas</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="f_q"><i class="fas fa-search"></i> Buscar</label>
                <input type="search" id="f_q" name="q" class="filter-input" maxlength="100"
                       placeholder="Proveedor, NIT o número" value="{{ $filtros['q'] ?? '' }}">
            </div>
            <button type="submit" class="btn-filter-apply">
                <i class="fas fa-filter"></i> Filtrar
            </button>
            @if($filtros)
            <a href="{{ route('compras.index') }}" class="btn-filter-clear">
                <i class="fas fa-times"></i> Limpiar
            </a>
            @endif
        </form>

        <div class="data-card-body">
            <div class="table-responsive">
                <table id="example1" class="table w-100">
                    <thead>
                        <tr>
                            <th style="width:5%;"><div class="th-content"><i class="fas fa-hashtag"></i><span>ID</span></div></th>
                            <th style="width:25%;"><div class="th-content"><i class="fas fa-truck"></i><span>Proveedor</span></div></th>
                            <th style="width:12%;"><div class="th-content"><i class="fas fa-calendar"></i><span>Fecha</span></div></th>
                            <th style="width:14%;"><div class="th-content"><i class="fas fa-dollar-sign"></i><span>Total</span></div></th>
                            <th style="width:12%;"><div class="th-content"><i class="fas fa-balance-scale"></i><span>Saldo</span></div></th>
                            <th style="width:10%;"><div class="th-content"><i class="fas fa-toggle-on"></i><span>Estado</span></div></th>
                            <th class="col-acciones" style="--acciones:5;"><div class="th-content"><i class="fas fa-cogs"></i><span>Acciones</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($compras as $compra)
                        @php
                            $saldoCartera = $compra->carteraProveedor->saldo_pendiente ?? 0;
                            $esAdmin = auth()->user()->esAdmin();
                            $puedeEliminar = $esAdmin && $compra->puedeEliminarse();
                            $puedeAnular = $esAdmin && $compra->puedeAnularse();
                        @endphp
                        <tr>
                            <td class="text-center" data-order="{{ $compra->id }}">
                                <span class="id-badge">{{ $compra->numero_formateado }}</span>
                            </td>
                            <td>
                                <div class="proveedor-cell">
                                    <i class="fas fa-building"></i>
                                    <span title="{{ $compra->proveedor->nombre }}">{{ Str::limit($compra->proveedor->nombre, 30) }}</span>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="date-badge">
                                    <i class="fas fa-calendar-day"></i>
                                    {{ \Carbon\Carbon::parse($compra->fecha_compra)->format('d/m/Y') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="total-badge">
                                    ${{ number_format($compra->total_compra, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="text-center" data-order="{{ $saldoCartera }}">
                                <span class="saldo-cell {{ $saldoCartera > 0 ? 'saldo-positivo' : 'saldo-cero' }}">
                                    ${{ number_format($saldoCartera, 0, ',', '.') }}
                                </span>
                            </td>
                            @php $estadoTexto = $compra->anulada ? 'Anulada' : ($compra->carteraProveedor ? $compra->carteraProveedor->estadoTexto() : ($saldoCartera > 0 ? 'Pendiente' : 'Pagado')); @endphp
                            <td class="text-center" data-search="{{ $estadoTexto }}">
                                @if($estadoTexto === 'Anulada')
                                    <span class="estado-mini estado-mini-anulada" title="{{ $compra->motivo_anulacion }}"><i class="fas fa-ban"></i> Anulada</span>
                                @elseif($estadoTexto === 'Pagado')
                                    <span class="estado-mini estado-mini-pagado"><i class="fas fa-check-circle"></i> Pagado</span>
                                @elseif($estadoTexto === 'Parcial')
                                    <span class="estado-mini estado-mini-parcial"><i class="fas fa-adjust"></i> Parcial</span>
                                @else
                                    <span class="estado-mini estado-mini-pendiente"><i class="fas fa-clock"></i> Pendiente</span>
                                @endif
                            </td>
                            <td class="text-center col-acciones">
                                {{-- Orden fijo: Abonar, Ver, Imprimir, Anular, Eliminar. Si una acción no aplica se reserva su espacio. --}}
                                <div class="btn-group-modern">
                                    @if(! $compra->anulada && $saldoCartera > 0)
                                    <button type="button"
                                            class="btn-mini btn-abonar"
                                            title="Registrar pago"
                                            data-toggle="tooltip"
                                            onclick="modalAbonoCompraAbrir('{{ route('compras.pagar', $compra->id) }}',
                                                             '{{ addslashes($compra->proveedor->nombre ?? 'Proveedor') }}',
                                                             {{ $saldoCartera }},
                                                             '{{ \Carbon\Carbon::parse($compra->fecha_compra)->toDateString() }}')">
                                        <i class="fas fa-hand-holding-usd"></i>
                                    </button>
                                    @else
                                    <span class="btn-mini btn-slot-vacio" aria-hidden="true"></span>
                                    @endif
                                    <a href="{{ route('compras.show', $compra->id) }}"
                                       class="btn-mini btn-ver"
                                       title="Ver detalle"
                                       data-toggle="tooltip">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('compras.pdf', $compra->id) }}"
                                       class="btn-mini btn-print"
                                       title="Orden de Compra PDF"
                                       data-toggle="tooltip"
                                       target="_blank">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    @if($puedeAnular)
                                    <button type="button"
                                            class="btn-mini btn-anular"
                                            title="Anular compra"
                                            data-toggle="tooltip"
                                            onclick="modalAnularCompraAbrir({{ $compra->id }})">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                    @else
                                    <span class="btn-mini btn-slot-vacio" aria-hidden="true"></span>
                                    @endif
                                    @if($puedeEliminar)
                                    <button type="button"
                                            class="btn-mini btn-eliminar"
                                            title="Eliminar"
                                            data-toggle="tooltip"
                                            onclick="confirmDelete({{ $compra->id }})">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    @else
                                    <span class="btn-mini btn-slot-vacio" aria-hidden="true"></span>
                                    @endif
                                </div>
                                @if($puedeEliminar)
                                <form id="delete-form-{{ $compra->id }}"
                                      action="{{ route('compras.destroy', $compra) }}"
                                      method="POST"
                                      style="display:none;">
                                    @csrf
                                    @method('DELETE')
                                </form>
                                @endif
                                @if($puedeAnular)
                                <form id="anular-form-{{ $compra->id }}"
                                      action="{{ route('compras.anular', $compra->id) }}"
                                      method="POST"
                                      style="display:none;">
                                    @csrf
                                    <input type="hidden" name="motivo" id="anular-motivo-{{ $compra->id }}" value="">
                                </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                {{-- Mensaje de tabla vacía: lo muestra DataTables (una fila con colspan rompe DataTables). --}}
                <div id="tabla-vacia" class="d-none">
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <p>No hay compras registradas</p>
                        <small>Comienza creando tu primera compra</small>
                    </div>
                </div>
            </div>
        </div>

        @include('partials.paginacion', ['paginador' => $compras, 'sufijo' => $filtros ? ' que cumplen el filtro' : ''])
    </div>

</div>
</div>

<style>
.proveedor-cell { display:flex; align-items:center; gap:0.4rem; overflow:hidden; }
.proveedor-cell i { color:#e67e22; font-size:1rem; flex-shrink:0; }
.proveedor-cell span { font-weight:600; color:#2c3e50; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
</style>

{{-- Modal de pago/abono reutilizado desde partial (estilo Cartera) --}}
@include('partials.abono-modal', [
    'modalId'    => 'modalAbonoCompra',
    'submitUrl'  => '',
    'entity'     => '',
    'saldo'      => 0,
    'titulo'     => 'Registrar Pago',
    'entityLabel'=> 'Saldo pendiente',
    'documento'  => 'compra',
])

@endsection

@push('scripts')
<script>
var dtCompras;

$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#example1')) {
        $('#example1').DataTable().destroy();
    }

    // Paginación, filtros y búsqueda los hace el servidor (formulario de arriba).
    // DataTables solo da el estilo de la tabla.
    dtCompras = $('#example1').DataTable({
        responsive: false,
        autoWidth: false,
        searching: false,
        paging: false,
        info: false,
        ordering: false,
        language: {
            sZeroRecords: "No se encontraron resultados",
            sEmptyTable: $('#tabla-vacia').html()
        }
    });
});

function confirmDelete(id) {
    Swal.fire({
        title: '¿Eliminar compra?',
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

function modalAnularCompraAbrir(id) {
    Swal.fire({
        title: '¿Anular compra #' + String(id).padStart(4, '0') + '?',
        html:
            '<p style="font-size:.88rem;color:#6b7280;margin:0 0 .6rem;">Se revertirá el stock de todos los productos y la cartera quedará cerrada. Esta acción es permanente.</p>' +
            '<input id="swal-motivo" class="swal2-input" placeholder="Motivo de anulación (obligatorio)" style="width:100%">',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-ban"></i> Anular',
        cancelButtonText: 'Cancelar',
        preConfirm: function() {
            var v = document.getElementById('swal-motivo').value.trim();
            if (v.length < 3) {
                Swal.showValidationMessage('Debes indicar un motivo (mínimo 3 caracteres).');
                return false;
            }
            document.getElementById('anular-motivo-' + id).value = v;
        }
    }).then(result => {
        if (result.isConfirmed) {
            document.getElementById('anular-form-' + id).submit();
        }
    });
}

</script>
@include('partials.filtros-script')
@endpush
