@extends('layouts.app')

@section('title', 'Listado de Clientes')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title"><i class="fas fa-users"></i> Gestión de Clientes</h1>
                <p class="page-subtitle">Administra y consulta la información de tus clientes</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ route('home') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                    <a href="{{ route('clientes.create') }}" class="btn-primary-custom">
                        <i class="fas fa-user-plus"></i><span>Nuevo Cliente</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    {{-- KPI Cards --}}
    <div class="row mb-4">
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-blue">
                <div class="stat-mini-icon"><i class="fas fa-users"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $clientes->count() }}</h3>
                    <p>Total Clientes</p>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $clientes->where('estado', 1)->count() }}</h3>
                    <p>Activos</p>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-ban"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $clientes->where('estado', 0)->count() }}</h3>
                    <p>Inactivos</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Clientes</h4>
            <div class="table-actions">
                <button class="btn-export" onclick="exportarExcel()">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
                <button class="btn-export" onclick="exportarPDF()">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
            </div>
        </div>

        <div class="data-card-body">
            <div class="table-responsive">
                <table id="example1" class="table w-100">
                    <thead>
                        <tr>
                            <th style="width:4%;"><div class="th-content"><i class="fas fa-hashtag"></i><span>ID</span></div></th>
                            <th style="width:18%;"><div class="th-content"><i class="fas fa-user"></i><span>Nombre</span></div></th>
                            <th style="width:10%;"><div class="th-content"><i class="fas fa-id-card"></i><span>Doc</span></div></th>
                            <th style="width:10%;"><div class="th-content"><i class="fas fa-phone"></i><span>Teléfono</span></div></th>
                            <th style="width:18%;"><div class="th-content"><i class="fas fa-map-marker-alt"></i><span>Dirección</span></div></th>
                            <th style="width:15%;"><div class="th-content"><i class="fas fa-envelope"></i><span>Correo</span></div></th>
                            <th style="width:12%;"><div class="th-content"><i class="fas fa-toggle-on"></i><span>Estado</span></div></th>
                            <th class="col-acciones" style="--acciones:3;"><div class="th-content"><i class="fas fa-cogs"></i><span>Acciones</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($clientes as $cliente)
                        <tr>
                            <td class="text-center">
                                <span class="id-badge">{{ $cliente->id }}</span>
                            </td>
                            <td>
                                <div class="cliente-cell">
                                    <i class="fas fa-user-circle"></i>
                                    <span>{{ Str::limit($cliente->nombre, 25) }}</span>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="doc-badge">{{ $cliente->nit }}</span>
                            </td>
                            <td class="text-center">
                                <span class="phone-text">
                                    <i class="fas fa-phone-alt"></i>
                                    {{ $cliente->telefono }}
                                </span>
                            </td>
                            <td>
                                <span class="address-text" title="{{ $cliente->direccion }}">
                                    {{ Str::limit($cliente->direccion, 25) }}
                                </span>
                            </td>
                            <td>
                                <span class="email-text" title="{{ $cliente->correo_electronico }}">
                                    {{ Str::limit($cliente->correo_electronico, 20) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <input data-type="cliente"
                                       data-url="{{ route('cambioestadocliente') }}"
                                       data-id="{{ $cliente->id }}"
                                       class="toggle-class"
                                       type="checkbox"
                                       data-onstyle="success"
                                       data-offstyle="danger"
                                       data-on="Activo"
                                       data-off="Inactivo"
                                       data-size="xs"
                                       {{ $cliente->estado ? 'checked' : '' }}
                                       {{ auth()->user()->esAdmin() ? '' : 'disabled' }}>
                            </td>
                            <td class="text-center col-acciones">
                                <div class="btn-group-modern">
                                    <a href="{{ route('clientes.show', $cliente) }}"
                                       class="btn-mini btn-ver"
                                       title="Ver"
                                       data-toggle="tooltip">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('clientes.edit', $cliente) }}"
                                       class="btn-mini btn-editar"
                                       title="Editar"
                                       data-toggle="tooltip">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if(auth()->user()->esAdmin())
                                    <button type="button"
                                            class="btn-mini btn-eliminar"
                                            title="Eliminar"
                                            data-toggle="tooltip"
                                            onclick="confirmDelete({{ $cliente->id }})">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    @else
                                    <span class="btn-mini btn-slot-vacio" aria-hidden="true"></span>
                                    @endif
                                </div>
                                <form id="delete-form-{{ $cliente->id }}"
                                      action="{{ route('clientes.destroy', $cliente) }}"
                                      method="POST"
                                      style="display:none;">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                {{-- Mensaje de tabla vacía: lo muestra DataTables (una fila con colspan rompe DataTables). --}}
                <div id="tabla-vacia" class="d-none">
                    <div class="empty-state">
                        <i class="fas fa-user-slash"></i>
                        <p>No hay clientes registrados</p>
                        <small>Comienza agregando tu primer cliente</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer">
            <small class="text-muted">
                <i class="fas fa-info-circle mr-1"></i>
                Total: <strong>{{ $clientes->count() }}</strong> registro(s)
            </small>
        </div>
    </div>

</div>
</div>

<style>
.cliente-cell { display:flex; align-items:center; gap:0.4rem; overflow:hidden; }
.cliente-cell i { color:#3498db; font-size:1rem; flex-shrink:0; }
.cliente-cell span { font-weight:600; color:#2c3e50; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.doc-badge { background:#e9ecef; color:#495057; padding:0.3rem 0.6rem; border-radius:5px; font-weight:600; font-size:0.75rem; display:inline-block; }
.phone-text { display:flex; align-items:center; justify-content:center; gap:0.3rem; font-weight:600; color:#2c3e50; font-size:0.8rem; }
.phone-text i { color:#27ae60; font-size:0.75rem; }
.address-text, .email-text { color:#6c757d; font-size:0.8rem; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.th-content { display:flex; align-items:center; justify-content:center; gap:0.3rem; }
.th-content i { color:#cfa63b; font-size:0.7rem; }
@keyframes fadeUp { from{opacity:0;transform:translateY(14px);} to{opacity:1;transform:none;} }
.stat-card-mini { animation: fadeUp .45s ease backwards; }
.stat-card-mini:nth-child(1) { animation-delay:.04s; }
.stat-card-mini:nth-child(2) { animation-delay:.09s; }
.stat-card-mini:nth-child(3) { animation-delay:.14s; }
.data-card { animation: fadeUp .45s .22s ease backwards; }
</style>

@endsection

@push('scripts')
<script>
var dtClientes;

$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#example1')) {
        $('#example1').DataTable().destroy();
    }

    dtClientes = $('#example1').DataTable({
        responsive: false,
        lengthChange: true,
        autoWidth: false,
        pageLength: 25,
        order: [[0, 'asc']],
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
                filename: 'Clientes_Kairos',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6],
                    format: { body: function(d, r, c, node) {
                        var $i = $(node).find('input.toggle-class');
                        if ($i.length) return $i.prop('checked') ? ($i.data('on') || 'Activo') : ($i.data('off') || 'Inactivo');
                        return $('<div>').html(d).text().trim();
                    }}
                }
            },
            {
                extend: 'pdf',
                title: '', messageTop: '', messageBottom: '',
                filename: 'Clientes_Kairos',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6],
                    format: { body: function(d, r, c, node) {
                        var $i = $(node).find('input.toggle-class');
                        if ($i.length) return $i.prop('checked') ? ($i.data('on') || 'Activo') : ($i.data('off') || 'Inactivo');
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
                                        { text: 'Reporte de Clientes', fontSize: 11, bold: true, color: '#1a1d23', margin: [0,2,0,0] },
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
                    tbl.table.widths = [20, '*', 70, 60, '*', '*', 55];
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
                if (!$(this).data('bs.toggle')) {
                    $(this).bootstrapToggle();
                }
            });
        }
    });
});

function exportarExcel() { dtClientes.button(0).trigger(); }
function exportarPDF()   { dtClientes.button(1).trigger(); }

function confirmDelete(id) {
    Swal.fire({
        title: '¿Eliminar registro?',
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
