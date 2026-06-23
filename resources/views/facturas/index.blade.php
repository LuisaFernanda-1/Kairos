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
                    <h3>{{ $facturas->count() }}</h3>
                    <p>Total Facturas</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $facturas->where('estado', 1)->count() }}</h3>
                    <p>Pagadas</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $facturas->where('estado', 0)->count() }}</h3>
                    <p>Pendientes</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-purple">
                <div class="stat-mini-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-mini-content">
                    <h3>${{ number_format($facturas->sum('total'), 0, ',', '.') }}</h3>
                    <p>Total General</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Facturas</h4>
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
                <label><i class="fas fa-toggle-on"></i> Estado</label>
                <select id="f_estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="pagada">Pagadas</option>
                    <option value="pendiente">Pendientes</option>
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
                            <th style="width:30%;"><div class="th-content"><i class="fas fa-user"></i><span>Cliente</span></div></th>
                            <th style="width:12%;"><div class="th-content"><i class="fas fa-calendar"></i><span>Fecha</span></div></th>
                            <th style="width:16%;"><div class="th-content"><i class="fas fa-dollar-sign"></i><span>Total</span></div></th>
                            <th style="width:10%;"><div class="th-content"><i class="fas fa-toggle-on"></i><span>Estado</span></div></th>
                            <th style="width:12%;"><div class="th-content"><i class="fas fa-cogs"></i><span>Acciones</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($facturas as $factura)
                        <tr>
                            <td class="text-center">
                                <span class="id-badge">#{{ str_pad($factura->id, 4, '0', STR_PAD_LEFT) }}</span>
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
                            <td class="text-center" data-search="{{ $factura->estado ? 'Pagado pagada' : 'Pendiente' }}">
                                <input data-type="factura"
                                       data-id="{{ $factura->id }}"
                                       class="toggle-class"
                                       type="checkbox"
                                       data-onstyle="success"
                                       data-offstyle="danger"
                                       data-on="Pagado"
                                       data-off="Pendiente"
                                       data-size="xs"
                                       {{ $factura->estado ? 'checked' : '' }}>
                            </td>
                            <td class="text-center">
                                <div class="btn-group-modern">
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
                                    <button type="button"
                                            class="btn-mini btn-eliminar"
                                            title="Eliminar"
                                            data-toggle="tooltip"
                                            onclick="confirmDelete({{ $factura->id }})">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                                <form id="delete-form-{{ $factura->id }}"
                                      action="{{ route('facturas.destroy', $factura) }}"
                                      method="POST"
                                      style="display:none;">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="fas fa-file-invoice"></i>
                                    <p>No hay facturas registradas</p>
                                    <small>Comienza creando tu primera factura</small>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            <small class="text-muted">
                <i class="fas fa-info-circle mr-1"></i>
                Total: <strong>{{ $facturas->count() }}</strong> registro(s)
            </small>
        </div>
    </div>

</div>
</div>

<style>
.cliente-cell { display:flex; align-items:center; gap:0.4rem; overflow:hidden; }
.cliente-cell i { color:#3498db; font-size:1rem; flex-shrink:0; }
.cliente-cell span { font-weight:600; color:#2c3e50; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.date-badge { display:inline-flex; align-items:center; gap:0.3rem; background:#e3f2fd; color:#1976d2; padding:0.3rem 0.6rem; border-radius:5px; font-weight:600; font-size:0.75rem; }
.date-badge i { font-size:0.7rem; }
.total-badge { background:linear-gradient(135deg,#27ae60 0%,#229954 100%); color:white; padding:0.3rem 0.8rem; border-radius:15px; font-weight:700; font-size:0.8rem; display:inline-block; }
.th-content { display:flex; align-items:center; justify-content:center; gap:0.3rem; }
.th-content i { color:#cfa63b; font-size:0.7rem; }
.filter-bar { display:flex; align-items:flex-end; flex-wrap:wrap; gap:.75rem; padding:.9rem 1.25rem; background:#f8fafc; border-bottom:1px solid #f3f4f6; }
.filter-group { display:flex; flex-direction:column; gap:.25rem; }
.filter-group label { font-size:.72rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.5px; }
.filter-group label i { color:#cfa63b; margin-right:.25rem; }
.filter-input { height:34px; border:1.5px solid #e5e7eb; border-radius:8px; padding:0 .75rem; font-size:.82rem; color:#374151; background:white; transition:border-color .2s; outline:none; min-width:130px; }
.filter-input:focus { border-color:#cfa63b; }
.btn-filter-clear { height:34px; padding:0 .9rem; background:white; border:1.5px solid #e5e7eb; border-radius:8px; font-size:.78rem; font-weight:600; color:#6b7280; cursor:pointer; transition:all .2s; display:flex; align-items:center; gap:.3rem; }
.btn-filter-clear:hover { background:#f43f5e; color:white; border-color:#f43f5e; }
@keyframes fadeUp { from{opacity:0;transform:translateY(14px);} to{opacity:1;transform:none;} }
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
var dtFacturas;

$.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
    if (settings.nTable.id !== 'example1') return true;
    var desde  = $('#f_desde').val();
    var hasta  = $('#f_hasta').val();
    var estado = $('#f_estado').val().toLowerCase();

    var rawFecha = data[2].replace(/[^0-9\/]/g, '').trim();
    var partes   = rawFecha.split('/');
    var fechaRow = partes.length === 3 ? new Date(partes[2], partes[1]-1, partes[0]) : null;

    if (desde && fechaRow && fechaRow < new Date(desde)) return false;
    if (hasta && fechaRow && fechaRow > new Date(hasta + 'T23:59:59')) return false;

    if (estado) {
        var txtEstado = data[4].toLowerCase();
        if (estado === 'pagada'    && !txtEstado.includes('pagad'))    return false;
        if (estado === 'pendiente' && !txtEstado.includes('pendiente')) return false;
    }
    return true;
});

$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#example1')) {
        $('#example1').DataTable().destroy();
    }

    dtFacturas = $('#example1').DataTable({
        responsive: false,
        lengthChange: true,
        autoWidth: false,
        pageLength: 25,
        order: [[0, 'desc']],
        language: {
            sLengthMenu: "Mostrar _MENU_ registros",
            sSearch: "", sSearchPlaceholder: "Buscar...",
            sZeroRecords: "No se encontraron resultados",
            sEmptyTable: "Sin datos disponibles",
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
                filename: 'Facturas_Kairos',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4],
                    format: { body: function(d, r, c, node) {
                        var $i = $(node).find('input.toggle-class');
                        if ($i.length) return $i.prop('checked') ? ($i.data('on') || 'Pagado') : ($i.data('off') || 'Pendiente');
                        return $('<div>').html(d).text().trim();
                    }}
                }
            },
            {
                extend: 'pdf',
                title: '', messageTop: '', messageBottom: '',
                filename: 'Facturas_Kairos',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4],
                    format: { body: function(d, r, c, node) {
                        var $i = $(node).find('input.toggle-class');
                        if ($i.length) return $i.prop('checked') ? ($i.data('on') || 'Pagado') : ($i.data('off') || 'Pendiente');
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
                                        { text: 'Reporte de Facturas', fontSize: 11, bold: true, color: '#1a1d23', margin: [0,2,0,0] },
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
                    tbl.table.widths = [30, '*', 65, 80, 55];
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
            $('#example1 .toggle-class').each(function () {
                if (!$(this).data('bs.toggle')) { $(this).bootstrapToggle(); }
            });
        }
    });

    $('#f_desde, #f_hasta, #f_estado').on('change input', function() { dtFacturas.draw(); });
    $('#f_clear').on('click', function() {
        $('#f_desde, #f_hasta').val('');
        $('#f_estado').val('');
        dtFacturas.draw();
    });
});

function exportarExcel() { dtFacturas.button(0).trigger(); }
function exportarPDF()   { dtFacturas.button(1).trigger(); }

function confirmDelete(id) {
    Swal.fire({
        title: '¿Eliminar factura?',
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
@endpush
