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
                    <h3>{{ $compras->count() }}</h3>
                    <p>Total Compras</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $compras->filter(fn($c) => ! $c->anulada && $c->carteraProveedor && $c->carteraProveedor->estadoTexto() === 'Pagado')->count() }}</h3>
                    <p>Pagadas</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $compras->filter(fn($c) => ! $c->anulada && (! $c->carteraProveedor || $c->carteraProveedor->estadoTexto() !== 'Pagado'))->count() }}</h3>
                    <p>Pendientes</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-purple">
                <div class="stat-mini-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-mini-content">
                    <h3>${{ number_format($compras->where('anulada', false)->sum('total_compra'), 0, ',', '.') }}</h3>
                    <p>Total General</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Compras</h4>
            <div class="table-actions">
                <button class="btn-export" onclick="exportarExcel()">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
                <button class="btn-export" onclick="exportarPDF()">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
            </div>
        </div>

        {{-- Filtros --}}
        <div class="filter-bar">
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Desde</label>
                <input type="date" id="f_desde" class="filter-input">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Hasta</label>
                <input type="date" id="f_hasta" class="filter-input">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-truck"></i> Proveedor</label>
                <input type="text" id="f_proveedor" class="filter-input" placeholder="Buscar proveedor...">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-toggle-on"></i> Estado</label>
                <select id="f_estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="pagado">Pagadas</option>
                    <option value="parcial">Parciales</option>
                    <option value="pendiente">Pendientes</option>
                    <option value="anulada">Anuladas</option>
                </select>
            </div>
            <button class="btn-filter-clear" id="f_clear">
                <i class="fas fa-times"></i> Limpiar
            </button>
        </div>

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

        <div class="card-footer">
            <small class="text-muted">
                <i class="fas fa-info-circle mr-1"></i>
                Total: <strong>{{ $compras->count() }}</strong> registro(s)
            </small>
        </div>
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

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (settings.nTable.id !== 'example1') return true;

    var desde     = $('#f_desde').val();
    var hasta     = $('#f_hasta').val();
    var proveedor = $('#f_proveedor').val().toLowerCase().trim();
    var estado    = $('#f_estado').val().toLowerCase();

    var rawFecha = data[2].replace(/[^0-9\/]/g, '').trim();
    var partes   = rawFecha.split('/');
    var fechaRow = partes.length === 3 ? new Date(partes[2], partes[1] - 1, partes[0]) : null;

    if (desde && fechaRow && fechaRow < new Date(desde)) return false;
    if (hasta && fechaRow && fechaRow > new Date(hasta + 'T23:59:59')) return false;

    if (proveedor && !data[1].toLowerCase().includes(proveedor)) return false;

    if (estado) {
        var txtEstado = data[5].toLowerCase();
        if (estado === 'pagado'    && !txtEstado.includes('pagado'))    return false;
        if (estado === 'parcial'   && !txtEstado.includes('parcial'))   return false;
        if (estado === 'pendiente' && !txtEstado.includes('pendiente')) return false;
        if (estado === 'anulada'   && !txtEstado.includes('anulada'))   return false;
    }

    return true;
});

$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#example1')) {
        $('#example1').DataTable().destroy();
    }

    dtCompras = $('#example1').DataTable({
        responsive: false,
        lengthChange: true,
        autoWidth: false,
        pageLength: 25,
        order: [[0, 'desc']],
        columnDefs: [{ targets: 'col-acciones', orderable: false }],
        language: {
            sLengthMenu: "Mostrar _MENU_ registros",
            sSearch: "", sSearchPlaceholder: "Buscar...",
            sZeroRecords: "No se encontraron resultados",
            sEmptyTable: $('#tabla-vacia').html(),
            sInfo: "_START_ – _END_ de _TOTAL_ registros",
            sInfoEmpty: "0 registros",
            sInfoFiltered: "(filtrado de _MAX_)",
            sLoadingRecords: "Cargando...",
            oPaginate: {
                sFirst: '<i class="fas fa-angle-double-left"></i>',
                sPrevious: '<i class="fas fa-angle-left"></i>',
                sNext: '<i class="fas fa-angle-right"></i>',
                sLast: '<i class="fas fa-angle-double-right"></i>'
            }
        },
        buttons: [
            {
                extend: 'excel',
                text: 'Excel',
                filename: 'Compras_Kairos',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5],
                    format: { body: function(d, r, c, node) {
                        return $('<div>').html(d).text().trim();
                    }}
                }
            },
            {
                extend: 'pdf',
                title: '', messageTop: '', messageBottom: '',
                filename: 'Compras_Kairos',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5],
                    format: { body: function(d, r, c, node) {
                        return $('<div>').html(d).text().trim();
                    }}
                },
                customize: function(doc) {
                    doc.pageMargins = [30, 50, 30, 40];
                    doc.content.unshift(
                        {
                            columns: [
                                {
                                    stack: [
                                        kairosLogoBlock(),
                                        { text: 'Sistema de Gestión Empresarial', fontSize: 7, color: '#9ca3af', margin: [0,3,0,0] }
                                    ],
                                    width: 90
                                },
                                {
                                    stack: [
                                        { text: 'KAIROS', fontSize: 18, bold: true, color: '#cfa63b', margin: [0,4,0,0] },
                                        { text: 'Reporte de Compras', fontSize: 11, bold: true, color: '#1a1d23', margin: [0,2,0,0] },
                                        { text: new Date().toLocaleDateString('es-CO', {year:'numeric',month:'long',day:'numeric'}), fontSize: 8, color: '#9ca3af', margin: [0,2,0,0] }
                                    ]
                                },
                                { text: '', width: 90 }
                            ],
                            margin: [0, 0, 0, 6]
                        },
                        { canvas: [{ type: 'line', x1: 0, y1: 0, x2: 762, y2: 0, lineWidth: 2, lineColor: '#cfa63b' }], margin: [0, 0, 0, 10] }
                    );
                    var tbl = doc.content.find(function(c) { return c.table; });
                    tbl.table.widths = [40, '*', 65, 75, 75, 55];
                    var body = tbl.table.body;
                    body[0] = body[0].map(function(c) {
                        return { text: typeof c === 'object' ? c.text : c, fillColor: '#1a1d23', color: '#e0bf6b', bold: true, fontSize: 8, alignment: 'center' };
                    });
                    for (var i = 1; i < body.length; i++) {
                        var fill = i % 2 === 0 ? '#f3f4f6' : null;
                        body[i] = body[i].map(function(c) {
                            return { text: typeof c === 'object' ? c.text : c, fontSize: 8, color: '#374151', fillColor: fill };
                        });
                    }
                    tbl.layout = {
                        hLineWidth: function(i) { return i <= 1 ? 1.5 : 0.5; },
                        vLineWidth: function() { return 0; },
                        hLineColor: function(i) { return i <= 1 ? '#cfa63b' : '#e5e7eb'; },
                        paddingLeft: function() { return 5; }, paddingRight: function() { return 5; },
                        paddingTop: function() { return 4; }, paddingBottom: function() { return 4; }
                    };
                    doc.footer = function(page, pages) {
                        return { columns: [
                            { text: 'Kairos · República de Colombia · Valores en COP', fontSize: 7, color: '#9ca3af', margin: [30,8] },
                            { text: 'Página ' + page + ' de ' + pages, fontSize: 7, color: '#9ca3af', alignment: 'right', margin: [0,8,30,0] }
                        ]};
                    };
                }
            }
        ],
        drawCallback: function () {
            return;
        }
    });

    $('#f_desde, #f_hasta, #f_estado').on('change input', function() { dtCompras.draw(); });
    $('#f_proveedor').on('input', function() { dtCompras.draw(); });
    $('#f_clear').on('click', function() {
        $('#f_desde, #f_hasta, #f_proveedor').val('');
        $('#f_estado').val('');
        dtCompras.draw();
    });
});

function exportarExcel() { dtCompras.button(0).trigger(); }
function exportarPDF()   { dtCompras.button(1).trigger(); }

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
@endpush
