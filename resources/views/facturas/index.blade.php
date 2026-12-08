@extends('layouts.app')

@section('title', 'Listado de Facturas')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title"><i class="fas fa-file-invoice-dollar"></i> Gestión de Facturas</h1>
                <p class="page-subtitle">Administra y consulta todas las facturas del sistema</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ route('home') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                    <a href="{{ route('facturas.create') }}" class="btn-primary-custom">
                        <i class="fas fa-plus-circle"></i><span>Nueva Factura</span>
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
                <div class="stat-mini-icon"><i class="fas fa-file-invoice"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $todas->count() }}</h3>
                    <p>Total Facturas</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $todas->filter(fn($f) => ! $f->anulada && $f->carteraCliente && $f->carteraCliente->estadoTexto() === 'Pagado')->count() }}</h3>
                    <p>Pagadas</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $todas->filter(fn($f) => ! $f->anulada && (! $f->carteraCliente || $f->carteraCliente->estadoTexto() !== 'Pagado'))->count() }}</h3>
                    <p>Pendientes</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-purple">
                <div class="stat-mini-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-mini-content">
                    <h3>${{ number_format($todas->where('anulada', false)->sum('total'), 0, ',', '.') }}</h3>
                    <p>Total General</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Facturas</h4>
            {{-- Exportan en el servidor todas las facturas del filtro actual (no solo la página visible). --}}
            <div class="table-actions">
                <a class="btn-export" id="btn-exportar-excel" title="Excel con las facturas del filtro"
                   href="{{ route('facturas.exportar.excel', $filtros) }}">
                    <i class="fas fa-file-excel"></i> Excel
                </a>
                <a class="btn-export" id="btn-exportar-pdf" title="Reporte PDF con las facturas del filtro" target="_blank"
                   href="{{ route('facturas.exportar.pdf', $filtros) }}">
                    <i class="fas fa-file-pdf"></i> PDF
                </a>
                <a class="btn-export" id="btn-imprimir-facturas" target="_blank"
                   title="Un PDF con cada factura del filtro en su propia página (máximo {{ $limiteImpresion }})"
                   href="{{ route('facturas.imprimir', $filtros) }}"
                   data-cantidad="{{ $facturas->count() }}" data-limite="{{ $limiteImpresion }}">
                    <i class="fas fa-print"></i> Imprimir facturas
                </a>
            </div>
        </div>

        {{-- Filtros: se aplican en el servidor con la misma consulta que las exportaciones. --}}
        <form class="filter-bar" id="form-filtros" method="GET" action="{{ route('facturas.index') }}">
            <div class="filter-group">
                <label for="f_desde"><i class="fas fa-calendar-alt"></i> Desde</label>
                <input type="date" id="f_desde" name="desde" class="filter-input" value="{{ $filtros['desde'] ?? '' }}">
            </div>
            <div class="filter-group">
                <label for="f_hasta"><i class="fas fa-calendar-alt"></i> Hasta</label>
                <input type="date" id="f_hasta" name="hasta" class="filter-input" value="{{ $filtros['hasta'] ?? '' }}">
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
                       placeholder="Cliente, NIT o número" value="{{ $filtros['q'] ?? '' }}">
            </div>
            <button type="submit" class="btn-filter-apply">
                <i class="fas fa-filter"></i> Filtrar
            </button>
            @if($filtros)
            <a href="{{ route('facturas.index') }}" class="btn-filter-clear" id="f_clear">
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
                            <th style="width:27%;"><div class="th-content"><i class="fas fa-user"></i><span>Cliente</span></div></th>
                            <th style="width:12%;"><div class="th-content"><i class="fas fa-calendar"></i><span>Fecha</span></div></th>
                            <th style="width:14%;"><div class="th-content"><i class="fas fa-dollar-sign"></i><span>Total</span></div></th>
                            <th style="width:12%;"><div class="th-content"><i class="fas fa-balance-scale"></i><span>Saldo</span></div></th>
                            <th style="width:10%;"><div class="th-content"><i class="fas fa-toggle-on"></i><span>Estado</span></div></th>
                            <th class="col-acciones" style="--acciones:4;"><div class="th-content"><i class="fas fa-cogs"></i><span>Acciones</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($facturas as $factura)
                        @php
                            $saldoCartera = $factura->carteraCliente->saldo_pendiente ?? 0;
                            $puedeAnular = $factura->puedeAnularse() && auth()->user()->esAdmin();
                        @endphp
                        <tr>
                            <td class="text-center" data-order="{{ $factura->id }}">
                                <span class="id-badge">{{ $factura->numero_formateado }}</span>
                            </td>
                            <td>
                                <div class="cliente-cell">
                                    <i class="fas fa-user-circle"></i>
                                    <span title="{{ $factura->cliente->nombre }}">{{ Str::limit($factura->cliente->nombre, 30) }}</span>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="date-badge">
                                    <i class="fas fa-calendar-day"></i>
                                    {{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="total-badge">
                                    ${{ number_format($factura->total, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="text-center" data-order="{{ $saldoCartera }}">
                                <span class="saldo-cell {{ $saldoCartera > 0 ? 'saldo-positivo' : 'saldo-cero' }}">
                                    ${{ number_format($saldoCartera, 0, ',', '.') }}
                                </span>
                            </td>
                            @php $estadoTexto = $factura->estadoListado(); @endphp
                            <td class="text-center" data-search="{{ $estadoTexto }}">
                                @if($estadoTexto === 'Anulada')
                                    <span class="estado-mini estado-mini-anulada" title="{{ $factura->motivo_anulacion }}"><i class="fas fa-ban"></i> Anulada</span>
                                @elseif($estadoTexto === 'Pagado')
                                    <span class="estado-mini estado-mini-pagado"><i class="fas fa-check-circle"></i> Pagado</span>
                                @elseif($estadoTexto === 'Parcial')
                                    <span class="estado-mini estado-mini-parcial"><i class="fas fa-adjust"></i> Parcial</span>
                                @else
                                    <span class="estado-mini estado-mini-pendiente"><i class="fas fa-clock"></i> Pendiente</span>
                                @endif
                            </td>
                            <td class="text-center col-acciones">
                                {{-- Orden fijo: Abonar, Ver, Imprimir, Anular. Si una acción no aplica se reserva su espacio. --}}
                                <div class="btn-group-modern">
                                    @if(! $factura->anulada && $saldoCartera > 0)
                                    <button type="button"
                                            class="btn-mini btn-abonar"
                                            title="Registrar pago"
                                            data-toggle="tooltip"
                                            onclick="modalAbonoFacturaAbrir('{{ route('facturas.pagar', $factura->id) }}',
                                                             '{{ addslashes($factura->cliente->nombre ?? 'Cliente') }}',
                                                             {{ $saldoCartera }},
                                                             '{{ \Carbon\Carbon::parse($factura->fecha)->toDateString() }}')">
                                        <i class="fas fa-hand-holding-usd"></i>
                                    </button>
                                    @else
                                    <span class="btn-mini btn-slot-vacio" aria-hidden="true"></span>
                                    @endif
                                    <a href="{{ route('facturas.show', $factura) }}"
                                       class="btn-mini btn-ver"
                                       title="Ver"
                                       data-toggle="tooltip">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('facturas.pdf', $factura->id) }}"
                                       class="btn-mini btn-print"
                                       title="Imprimir PDF"
                                       data-toggle="tooltip"
                                       target="_blank">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    @if($puedeAnular)
                                    <button type="button"
                                            class="btn-mini btn-anular"
                                            title="Anular factura"
                                            data-toggle="tooltip"
                                            onclick="modalAnularFacturaAbrir({{ $factura->id }}, '{{ $factura->numero_formateado }}')">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                    @else
                                    <span class="btn-mini btn-slot-vacio" aria-hidden="true"></span>
                                    @endif
                                </div>
                                @if($puedeAnular)
                                <form id="anular-form-{{ $factura->id }}"
                                      action="{{ route('facturas.anular', $factura->id) }}"
                                      method="POST"
                                      style="display:none;">
                                    @csrf
                                    <input type="hidden" name="motivo" id="anular-motivo-{{ $factura->id }}" value="">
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
                        <i class="fas fa-file-invoice"></i>
                        @if($filtros)
                        <p>No hay facturas que cumplan el filtro</p>
                        <small>Cambia las fechas, el estado o la búsqueda</small>
                        @else
                        <p>No hay facturas registradas</p>
                        <small>Comienza creando tu primera factura</small>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer">
            <small class="text-muted">
                <i class="fas fa-info-circle mr-1"></i>
                Total: <strong>{{ $facturas->count() }}</strong> registro(s)@if($filtros) que cumplen el filtro, de {{ $todas->count() }}@endif
            </small>
        </div>
    </div>

</div>
</div>

<style>
.cliente-cell { display:flex; align-items:center; gap:0.4rem; overflow:hidden; }
.cliente-cell i { color:#3498db; font-size:1rem; flex-shrink:0; }
.cliente-cell span { font-weight:600; color:#2c3e50; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.btn-filter-apply { height:34px; padding:0 .9rem; background:linear-gradient(135deg,#cfa63b,#e0bf6b); border:none; border-radius:8px; font-size:.78rem; font-weight:700; color:#1a1d23; cursor:pointer; display:flex; align-items:center; gap:.3rem; }
.btn-filter-apply:hover { box-shadow:0 3px 10px rgba(207,166,59,.4); }
a.btn-filter-clear, a.btn-export { text-decoration:none; }
</style>

{{-- Modal de pago/abono reutilizado desde partial (estilo Cartera) --}}
@include('partials.abono-modal', [
    'modalId'    => 'modalAbonoFactura',
    'submitUrl'  => '',
    'entity'     => '',
    'saldo'      => 0,
    'titulo'     => 'Registrar Pago',
    'entityLabel'=> 'Saldo pendiente',
    'documento'  => 'factura',
])

@endsection

@push('scripts')
<script>
var dtFacturas;

$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#example1')) {
        $('#example1').DataTable().destroy();
    }

    // DataTables solo pagina y ordena: los filtros y la búsqueda los hace el servidor
    // (formulario de arriba), con la misma consulta que las exportaciones.
    dtFacturas = $('#example1').DataTable({
        responsive: false,
        lengthChange: true,
        autoWidth: false,
        searching: false,
        pageLength: 25,
        order: [[0, 'desc']],
        columnDefs: [{ targets: 'col-acciones', orderable: false }],
        language: {
            sLengthMenu: "Mostrar _MENU_ registros",
            sZeroRecords: "No se encontraron resultados",
            sEmptyTable: $('#tabla-vacia').html(),
            sInfo: "_START_ – _END_ de _TOTAL_ registros",
            sInfoEmpty: "0 registros",
            sLoadingRecords: "Cargando...",
            oPaginate: {
                sFirst: '<i class="fas fa-angle-double-left"></i>',
                sPrevious: '<i class="fas fa-angle-left"></i>',
                sNext: '<i class="fas fa-angle-right"></i>',
                sLast: '<i class="fas fa-angle-double-right"></i>'
            }
        }
    });

    var $form = $('#form-filtros');

    function fechasValidas() {
        var desde = $('#f_desde').val(), hasta = $('#f_hasta').val();
        if (desde && hasta && desde > hasta) {
            Swal.fire({ icon: 'warning', title: 'Rango de fechas inválido', text: 'La fecha "Desde" no puede ser mayor que la fecha "Hasta".' });
            return false;
        }
        return true;
    }

    $form.on('submit', function (e) {
        if (!fechasValidas()) { e.preventDefault(); return; }
        // No manda parámetros vacíos: la URL queda limpia (?desde=...&estado=...).
        $form.find('input, select').each(function () { if (!this.value) this.disabled = true; });
    });
    // Al volver con "Atrás" el navegador restaura la página: se reactivan los campos.
    $(window).on('pageshow', function () { $form.find(':disabled').prop('disabled', false); });

    // Fechas y estado filtran al cambiar; la búsqueda con Enter o el botón Filtrar.
    $('#f_desde, #f_hasta, #f_estado').on('change', function () {
        if (fechasValidas()) $form.trigger('submit');
    });

    // Imprimir facturas: máximo por impresión (el servidor también lo valida).
    $('#btn-imprimir-facturas').on('click', function (e) {
        var cantidad = parseInt(this.dataset.cantidad, 10), limite = parseInt(this.dataset.limite, 10);
        if (cantidad === 0) {
            e.preventDefault();
            Swal.fire({ icon: 'info', title: 'Sin facturas', text: 'No hay facturas que cumplan el filtro para imprimir.' });
        } else if (cantidad > limite) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'Demasiadas facturas',
                text: 'El filtro tiene ' + cantidad + ' facturas y el máximo para imprimir es ' + limite + '. Usa un rango de fechas más corto.' });
        }
    });
});

function modalAnularFacturaAbrir(id, numero) {
    Swal.fire({
        title: '¿Anular factura ' + numero + '?',
        html:
            '<p style="font-size:.88rem;color:#6b7280;margin:0 0 .6rem;">El stock vuelve al inventario y la cartera queda cerrada. La factura se conserva con su número como anulada. Esta acción es permanente.</p>' +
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
@endpush
