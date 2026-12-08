@extends('layouts.app')

@section('title', 'Cartera de Proveedores')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title"><i class="fas fa-money-check-alt"></i> Cartera de Proveedores</h1>
                <p class="page-subtitle">Control de cuentas por pagar y abonos</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ route('home') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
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
                <div class="stat-mini-icon"><i class="fas fa-list"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $cartera_proveedores->count() }}</h3>
                    <p>Total Registros</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $cartera_proveedores->filter(fn($c) => $c->estadoTexto() === 'Pendiente')->count() }}</h3>
                    <p>Pendientes</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-purple">
                <div class="stat-mini-icon"><i class="fas fa-adjust"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $cartera_proveedores->filter(fn($c) => $c->estadoTexto() === 'Parcial')->count() }}</h3>
                    <p>Pago Parcial</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-mini-content">
                    <h3>${{ number_format($cartera_proveedores->sum('saldo_pendiente'), 0, ',', '.') }}</h3>
                    <p>Total por Pagar</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Cartera</h4>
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
                <label><i class="fas fa-truck"></i> Proveedor</label>
                <input type="text" id="cp_proveedor" class="filter-input" placeholder="Buscar proveedor...">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-toggle-on"></i> Estado</label>
                <select id="cp_estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="pagado">Pagado</option>
                    <option value="parcial">Parcial</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="anulada">Anulada</option>
                </select>
            </div>
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Vence Desde</label>
                <input type="date" id="cp_vence_desde" class="filter-input">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Vence Hasta</label>
                <input type="date" id="cp_vence_hasta" class="filter-input">
            </div>
            <button class="btn-filter-clear" id="cp_clear">
                <i class="fas fa-times"></i> Limpiar
            </button>
        </div>

        <div class="data-card-body">
            <div class="table-responsive">
                <table id="example1" class="table w-100 tabla-cartera">
                    <thead>
                        <tr>
                            <th style="width:8%">  <div class="th-content"><i class="fas fa-shopping-cart"></i><span>Compra</span></div></th>
                            <th style="width:20%"> <div class="th-content"><i class="fas fa-truck"></i><span>Proveedor</span></div></th>
                            <th style="width:12%"> <div class="th-content"><i class="fas fa-dollar-sign"></i><span>Deuda Total</span></div></th>
                            <th style="width:11%"> <div class="th-content"><i class="fas fa-check-circle"></i><span>Abonado</span></div></th>
                            <th style="width:11%"> <div class="th-content"><i class="fas fa-exclamation-circle"></i><span>Saldo</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-tasks"></i><span>Progreso</span></div></th>
                            <th style="width:9%">  <div class="th-content"><i class="fas fa-toggle-on"></i><span>Estado</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-calendar-alt"></i><span>Vencimiento</span></div></th>
                            <th class="col-acciones" style="--acciones:2;"><div class="th-content"><i class="fas fa-cogs"></i><span>Acciones</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cartera_proveedores as $c)
                        @php
                            $abonado    = $c->totalAbonado();
                            $porcentaje = $c->porcentajePagado();
                            $estado     = $c->estadoTexto();
                            $vencido    = $c->estaVencido();
                        @endphp
                        <tr class="{{ $vencido ? 'row-vencido' : '' }}">
                            <td data-order="{{ $c->compra_id }}">
                                <span class="id-badge">{{ \App\Models\Compra::formatearNumero($c->compra_id) }}</span>
                                <small class="cartera-ref">Cartera #{{ str_pad($c->id, 3, '0', STR_PAD_LEFT) }}</small>
                            </td>
                            <td>
                                <div class="entity-cell">
                                    <i class="fas fa-truck"></i>
                                    <span>{{ $c->compra->proveedor->nombre ?? 'N/A' }}</span>
                                </div>
                            </td>
                            <td><strong>${{ number_format($c->monto_total, 0, ',', '.') }}</strong></td>
                            <td><span class="abonado-badge">${{ number_format($abonado, 0, ',', '.') }}</span></td>
                            <td data-order="{{ $c->saldo_pendiente }}"><span class="saldo-badge {{ $c->saldo_pendiente > 0 ? 'saldo-positivo' : 'saldo-cero' }}">${{ number_format($c->saldo_pendiente, 0, ',', '.') }}</span></td>
                            <td style="min-width:80px;">
                                <div class="progress-wrap">
                                    <div class="progress" style="height:8px;">
                                        <div class="progress-bar progress-{{ $porcentaje >= 100 ? 'pagado' : ($porcentaje > 0 ? 'parcial' : 'pendiente') }}"
                                             style="width:{{ $porcentaje }}%"></div>
                                    </div>
                                    <small>{{ $porcentaje }}%</small>
                                </div>
                            </td>
                            <td>
                                <span class="estado-mini estado-mini-{{ strtolower($estado) }}">
                                    @if($estado === 'Pagado') <i class="fas fa-check-circle"></i>
                                    @elseif($estado === 'Parcial') <i class="fas fa-adjust"></i>
                                    @elseif($estado === 'Anulada') <i class="fas fa-ban"></i>
                                    @else <i class="fas fa-clock"></i>
                                    @endif
                                    {{ $estado }}
                                </span>
                            </td>
                            <td>
                                @if($c->fecha_vencimiento)
                                    <span class="{{ $vencido ? 'vencido-text' : 'fecha-text' }}">
                                        <i class="fas fa-calendar{{ $vencido ? '-times' : '-alt' }}"></i>
                                        {{ $c->fecha_vencimiento->format('d/m/Y') }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="col-acciones">
                                {{-- Orden fijo: Abonar, Ver. Si no hay saldo se reserva el espacio del botón Abonar. --}}
                                <div class="btn-group-modern">
                                    @if($c->saldo_pendiente > 0 && ! $c->anulada)
                                    <button type="button"
                                            class="btn-mini btn-abonar"
                                            title="Registrar abono"
                                            data-toggle="tooltip"
                                            onclick="modalAbonoCarteraAbrir('{{ route('compras.pagar', $c->compra_id) }}', '{{ addslashes($c->compra->proveedor->nombre ?? 'Proveedor') }}', {{ $c->saldo_pendiente }}, '{{ $c->compra?->fecha_compra ? \Carbon\Carbon::parse($c->compra->fecha_compra)->toDateString() : '' }}')">
                                        <i class="fas fa-hand-holding-usd"></i>
                                    </button>
                                    @else
                                    <span class="btn-mini btn-slot-vacio" aria-hidden="true"></span>
                                    @endif
                                    <a href="{{ route('carteraProveedores.show', $c->id) }}"
                                       class="btn-mini btn-ver" title="Ver detalle" data-toggle="tooltip">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                {{-- Mensaje de tabla vacía: lo muestra DataTables (una fila con colspan rompe DataTables). --}}
                <div id="tabla-vacia" class="d-none">
                    <div class="empty-state">
                        <i class="fas fa-money-check-alt"></i>
                        <p>No hay registros en cartera</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer">
            <small class="text-muted">
                <i class="fas fa-info-circle mr-1"></i>
                Total: <strong>{{ $cartera_proveedores->count() }}</strong> registro(s)
            </small>
        </div>
    </div>

</div>
</div>

{{-- Modal de abono compartido: mismo diseño y "Pagar todo" que en facturas y compras. --}}
@include('partials.abono-modal', [
    'modalId'     => 'modalAbonoCartera',
    'titulo'      => 'Registrar Abono',
    'entityLabel' => 'Saldo pendiente',
    'documento'   => 'compra',
])

@include('partials.cartera-estilos')

@endsection

@push('scripts')
<script>
var dtCarteraP;

// En la exportación, la primera columna lleva solo el número del documento (sin el # de cartera).
function exportarCelda(d, r, c, node) {
    return c === 0 ? $(node).find('.id-badge').text().trim() : $('<div>').html(d).text().trim();
}

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (settings.nTable.id !== 'example1') return true;

    var proveedor = $('#cp_proveedor').val().toLowerCase().trim();
    var estado    = $('#cp_estado').val().toLowerCase();
    var vDesde    = $('#cp_vence_desde').val();
    var vHasta    = $('#cp_vence_hasta').val();

    if (proveedor && !data[1].toLowerCase().includes(proveedor)) return false;
    if (estado && !data[6].toLowerCase().includes(estado)) return false;

    if (vDesde || vHasta) {
        var rawV  = data[7].replace(/[^0-9\/]/g, '').trim();
        var pV    = rawV.split('/');
        var fechaV = pV.length === 3 ? new Date(pV[2], pV[1] - 1, pV[0]) : null;
        if (vDesde && (!fechaV || fechaV < new Date(vDesde))) return false;
        if (vHasta && (!fechaV || fechaV > new Date(vHasta + 'T23:59:59'))) return false;
    }

    return true;
});

$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#example1')) {
        $('#example1').DataTable().destroy();
    }

    dtCarteraP = $('#example1').DataTable({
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
                filename: 'CarteraProveedores_Kairos',
                exportOptions: { columns: [0, 1, 2, 3, 4, 6, 7], format: { body: exportarCelda } }
            },
            {
                extend: 'pdf',
                title: '', messageTop: '', messageBottom: '',
                filename: 'CarteraProveedores_Kairos',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: { columns: [0, 1, 2, 3, 4, 6, 7], format: { body: exportarCelda } },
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
                                        { text: 'Reporte de Cartera de Proveedores', fontSize: 11, bold: true, color: '#1a1d23', margin: [0,2,0,0] },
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
                    tbl.table.widths = [30, '*', 65, 65, 65, 55, 60];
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
        ]
    });

    $('#cp_proveedor').on('input', function() { dtCarteraP.draw(); });
    $('#cp_estado, #cp_vence_desde, #cp_vence_hasta').on('change input', function() { dtCarteraP.draw(); });
    $('#cp_clear').on('click', function() {
        $('#cp_proveedor').val('');
        $('#cp_estado').val('');
        $('#cp_vence_desde, #cp_vence_hasta').val('');
        dtCarteraP.draw();
    });
});

function exportarExcel() { dtCarteraP.button(0).trigger(); }
function exportarPDF()   { dtCarteraP.button(1).trigger(); }

</script>
@endpush
