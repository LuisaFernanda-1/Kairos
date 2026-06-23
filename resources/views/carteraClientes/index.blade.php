@extends('layouts.app')

@section('title', 'Cartera de Clientes')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title"><i class="fas fa-wallet"></i> Cartera de Clientes</h1>
                <p class="page-subtitle">Control de cuentas por cobrar y abonos</p>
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
                    <h3>{{ $cartera_clientes->count() }}</h3>
                    <p>Total Registros</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $cartera_clientes->filter(fn($c) => $c->estadoTexto() === 'Pendiente')->count() }}</h3>
                    <p>Pendientes</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-purple">
                <div class="stat-mini-icon"><i class="fas fa-adjust"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $cartera_clientes->filter(fn($c) => $c->estadoTexto() === 'Parcial')->count() }}</h3>
                    <p>Pago Parcial</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-mini-content">
                    <h3>${{ number_format($cartera_clientes->sum('saldo_pendiente'), 0, ',', '.') }}</h3>
                    <p>Total por Cobrar</p>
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
                <label><i class="fas fa-user"></i> Cliente</label>
                <input type="text" id="cc_cliente" class="filter-input" placeholder="Buscar cliente...">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-toggle-on"></i> Estado</label>
                <select id="cc_estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="pagado">Pagado</option>
                    <option value="parcial">Parcial</option>
                    <option value="pendiente">Pendiente</option>
                </select>
            </div>
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Vence Desde</label>
                <input type="date" id="cc_vence_desde" class="filter-input">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Vence Hasta</label>
                <input type="date" id="cc_vence_hasta" class="filter-input">
            </div>
            <button class="btn-filter-clear" id="cc_clear">
                <i class="fas fa-times"></i> Limpiar
            </button>
        </div>

        <div class="data-card-body">
            <div class="table-responsive">
                <table id="example1" class="table w-100">
                    <thead>
                        <tr>
                            <th style="width:5%">  <div class="th-content"><i class="fas fa-hashtag"></i><span>ID</span></div></th>
                            <th style="width:20%"> <div class="th-content"><i class="fas fa-user"></i><span>Cliente</span></div></th>
                            <th style="width:8%">  <div class="th-content"><i class="fas fa-file-invoice"></i><span>Factura</span></div></th>
                            <th style="width:12%"> <div class="th-content"><i class="fas fa-dollar-sign"></i><span>Deuda Total</span></div></th>
                            <th style="width:11%"> <div class="th-content"><i class="fas fa-check-circle"></i><span>Abonado</span></div></th>
                            <th style="width:11%"> <div class="th-content"><i class="fas fa-exclamation-circle"></i><span>Saldo</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-tasks"></i><span>Progreso</span></div></th>
                            <th style="width:9%">  <div class="th-content"><i class="fas fa-toggle-on"></i><span>Estado</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-calendar-alt"></i><span>Vencimiento</span></div></th>
                            <th style="width:10%"> <div class="th-content"><i class="fas fa-cogs"></i><span>Acciones</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cartera_clientes as $c)
                        @php
                            $abonado    = $c->totalAbonado();
                            $porcentaje = $c->porcentajePagado();
                            $estado     = $c->estadoTexto();
                            $vencido    = $c->estaVencido();
                        @endphp
                        <tr class="{{ $vencido ? 'row-vencido' : '' }}">
                            <td><span class="id-badge">#{{ str_pad($c->id, 3, '0', STR_PAD_LEFT) }}</span></td>
                            <td>
                                <div class="entity-cell">
                                    <i class="fas fa-user-circle" style="color:#cfa63b;"></i>
                                    <span>{{ $c->factura->cliente->nombre ?? 'N/A' }}</span>
                                </div>
                            </td>
                            <td><span class="factura-badge">#{{ $c->factura_id }}</span></td>
                            <td><strong>${{ number_format($c->monto_total, 0, ',', '.') }}</strong></td>
                            <td><span class="abonado-badge">${{ number_format($abonado, 0, ',', '.') }}</span></td>
                            <td><span class="saldo-badge">${{ number_format($c->saldo_pendiente, 0, ',', '.') }}</span></td>
                            <td style="min-width:130px;">
                                <div class="progress-wrap">
                                    <div class="progress" style="height:8px;">
                                        <div class="progress-bar bg-{{ $porcentaje >= 100 ? 'success' : ($porcentaje > 0 ? 'warning' : 'danger') }}"
                                             style="width:{{ $porcentaje }}%"></div>
                                    </div>
                                    <small>{{ $porcentaje }}%</small>
                                </div>
                            </td>
                            <td>
                                <span class="estado-pill estado-{{ strtolower($estado) }}">
                                    @if($estado === 'Pagado') <i class="fas fa-check-circle"></i>
                                    @elseif($estado === 'Parcial') <i class="fas fa-adjust"></i>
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
                            <td>
                                <div class="btn-group-modern">
                                    <a href="{{ route('carteraClientes.show', $c->id) }}"
                                       class="btn-mini btn-ver" title="Ver detalle" data-toggle="tooltip">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if($c->saldo_pendiente > 0)
                                    <button type="button"
                                            class="btn-mini btn-abonar-modal"
                                            title="Registrar abono"
                                            data-toggle="tooltip"
                                            onclick="abrirModalAbono('{{ route('carteraClientes.abono', $c->id) }}', '{{ addslashes($c->factura->cliente->nombre ?? 'Cliente') }}', {{ $c->saldo_pendiente }})">
                                        <i class="fas fa-hand-holding-usd"></i>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="fas fa-wallet"></i>
                                    <p>No hay registros en cartera</p>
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
                Total: <strong>{{ $cartera_clientes->count() }}</strong> registro(s)
            </small>
        </div>
    </div>

</div>
</div>

{{-- Modal: Registrar Abono --}}
<div class="modal fade" id="modalAbono" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width:440px;">
        <div class="modal-content abono-modal-content">

            {{-- Header oscuro estilo Kairos --}}
            <div class="abono-modal-header">
                <div class="abono-modal-icon">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
                <div>
                    <h5 class="abono-modal-title">Registrar Abono</h5>
                    <p class="abono-modal-sub" id="modalAbonoCliente"></p>
                </div>
                <button type="button" class="abono-modal-close" data-dismiss="modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="formAbono" method="POST" action="">
                @csrf

                {{-- Saldo info --}}
                <div class="abono-saldo-bar">
                    <span class="abono-saldo-label"><i class="fas fa-exclamation-circle"></i> Saldo pendiente</span>
                    <span class="abono-saldo-value" id="modalAbonoMax"></span>
                </div>

                <div class="abono-modal-body">

                    {{-- Monto --}}
                    <div class="abono-field">
                        <label class="abono-label">Monto a abonar <span class="abono-req">*</span></label>
                        <div class="abono-input-wrap">
                            <span class="abono-prefix">$</span>
                            <input type="number" name="monto" id="modalMontoInput"
                                   class="abono-input" step="1" min="1"
                                   placeholder="0" required>
                        </div>
                    </div>

                    {{-- Método --}}
                    <div class="abono-field">
                        <label class="abono-label">Método de pago <span class="abono-req">*</span></label>
                        <select name="metodo_pago" class="abono-select" required>
                            <option value="">Seleccionar...</option>
                            <option value="efectivo">💵 Efectivo</option>
                            <option value="transferencia">🏦 Transferencia</option>
                            <option value="cheque">📄 Cheque</option>
                            <option value="tarjeta">💳 Tarjeta</option>
                        </select>
                    </div>

                    {{-- Observación --}}
                    <div class="abono-field mb-0">
                        <label class="abono-label">Observación <span style="font-weight:400;color:#9ca3af;">(opcional)</span></label>
                        <textarea name="observacion" class="abono-textarea" rows="2"
                                  placeholder="Ej: Pago cuota enero..."></textarea>
                    </div>
                </div>

                <div class="abono-modal-footer">
                    <button type="button" class="abono-btn-cancel" data-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="abono-btn-confirm">
                        <i class="fas fa-check"></i> Confirmar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.row-vencido { background:#fff5f5 !important; }
.row-vencido:hover { background:#ffe8e8 !important; }
.estado-pill { padding:0.3rem 0.75rem; border-radius:20px; font-size:0.75rem; font-weight:700; display:inline-flex; align-items:center; gap:0.3rem; }
.estado-pagado { background:rgba(39,174,96,0.12); color:#27ae60; border:1px solid rgba(39,174,96,0.3); }
.estado-parcial { background:rgba(243,156,18,0.12); color:#f39c12; border:1px solid rgba(243,156,18,0.3); }
.estado-pendiente { background:rgba(231,76,60,0.12); color:#e74c3c; border:1px solid rgba(231,76,60,0.3); }
.vencido-text { color:#e74c3c; font-size:0.8rem; font-weight:600; }
.fecha-text { color:#6c757d; font-size:0.8rem; }
.abonado-badge { background:rgba(39,174,96,0.12); color:#27ae60; padding:0.25rem 0.6rem; border-radius:5px; font-weight:700; font-size:0.8rem; }
.saldo-badge { background:rgba(231,76,60,0.12); color:#e74c3c; padding:0.25rem 0.6rem; border-radius:5px; font-weight:700; font-size:0.8rem; }
.factura-badge { background:#e3f2fd; color:#1976d2; padding:0.25rem 0.6rem; border-radius:5px; font-weight:600; font-size:0.75rem; }
.entity-cell { display:flex; align-items:center; gap:0.5rem; }
.entity-cell span { font-weight:600; color:#2c3e50; }
.progress-wrap { display:flex; flex-direction:column; gap:0.2rem; }
.progress-wrap small { font-size:0.7rem; color:#6c757d; }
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
.btn-abonar-modal { background:linear-gradient(135deg,#cfa63b,#e0bf6b); color:white; }
.btn-abonar-modal:hover { opacity:.9; transform:translateY(-2px); box-shadow:0 4px 12px rgba(207,166,59,.35); color:white; }
.th-content { display:flex; align-items:center; justify-content:center; gap:.3rem; }

/* ── Modal Abono ── */
.abono-modal-content { border:none; border-radius:16px; overflow:hidden; box-shadow:0 24px 64px rgba(0,0,0,.18); }
.abono-modal-header { background:#1a1d23; display:flex; align-items:center; gap:1rem; padding:1.25rem 1.5rem; position:relative; border-bottom:2px solid #cfa63b; }
.abono-modal-icon { width:40px; height:40px; border-radius:10px; background:rgba(207,166,59,.15); border:1px solid rgba(207,166,59,.3); display:flex; align-items:center; justify-content:center; color:#cfa63b; font-size:1.1rem; flex-shrink:0; }
.abono-modal-title { color:#fff; font-weight:700; font-size:.95rem; margin:0; line-height:1.2; }
.abono-modal-sub { color:#9ca3af; font-size:.8rem; margin:0; font-weight:500; min-height:1em; }
.abono-modal-close { position:absolute; right:1.25rem; top:50%; transform:translateY(-50%); background:rgba(255,255,255,.08); border:none; color:#9ca3af; width:30px; height:30px; border-radius:8px; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:all .2s; }
.abono-modal-close:hover { background:rgba(231,76,60,.2); color:#e74c3c; }
.abono-saldo-bar { background:#fffdf5; border-bottom:1px solid #fde68a; padding:.55rem 1.5rem; display:flex; justify-content:space-between; align-items:center; }
.abono-saldo-label { font-size:.73rem; font-weight:600; color:#92400e; }
.abono-saldo-label i { margin-right:.3rem; }
.abono-saldo-value { font-size:.88rem; font-weight:800; color:#b45309; }
.abono-modal-body { padding:1.35rem 1.5rem; }
.abono-field { margin-bottom:1rem; }
.abono-label { font-size:.72rem; font-weight:700; color:#374151; text-transform:uppercase; letter-spacing:.5px; display:block; margin-bottom:.35rem; }
.abono-req { color:#e74c3c; }
.abono-input-wrap { display:flex; align-items:center; border:2px solid #e9ecef; border-radius:9px; overflow:hidden; transition:border-color .2s; }
.abono-input-wrap:focus-within { border-color:#cfa63b; box-shadow:0 0 0 3px rgba(207,166,59,.1); }
.abono-prefix { background:#f8f9fa; padding:.6rem .85rem; font-weight:700; color:#6b7280; font-size:.9rem; border-right:1px solid #e9ecef; }
.abono-input { border:none; outline:none; padding:.6rem .9rem; font-size:.9rem; font-weight:600; color:#111827; flex:1; width:0; background:transparent; }
.abono-select { width:100%; padding:.62rem .9rem; border:2px solid #e9ecef; border-radius:9px; font-size:.87rem; color:#374151; font-weight:500; background:white; transition:border-color .2s; outline:none; }
.abono-select:focus { border-color:#cfa63b; box-shadow:0 0 0 3px rgba(207,166,59,.1); }
.abono-textarea { width:100%; padding:.62rem .9rem; border:2px solid #e9ecef; border-radius:9px; font-size:.85rem; color:#374151; resize:none; transition:border-color .2s; outline:none; }
.abono-textarea:focus { border-color:#cfa63b; box-shadow:0 0 0 3px rgba(207,166,59,.1); }
.abono-modal-footer { padding:.9rem 1.5rem; border-top:1px solid #f0f0f0; display:flex; gap:.6rem; justify-content:flex-end; background:#fafafa; }
.abono-btn-cancel { background:white; border:1.5px solid #e9ecef; color:#6b7280; padding:.55rem 1.2rem; border-radius:8px; font-weight:600; font-size:.85rem; cursor:pointer; transition:all .2s; }
.abono-btn-cancel:hover { border-color:#9ca3af; color:#374151; }
.abono-btn-confirm { background:linear-gradient(135deg,#cfa63b,#e0bf6b); border:none; color:white; padding:.55rem 1.4rem; border-radius:8px; font-weight:700; font-size:.85rem; cursor:pointer; transition:all .2s; display:flex; align-items:center; gap:.4rem; box-shadow:0 3px 10px rgba(207,166,59,.3); }
.abono-btn-confirm:hover { transform:translateY(-1px); box-shadow:0 5px 14px rgba(207,166,59,.4); }
</style>

@endsection

@push('scripts')
<script>
var dtCarteraC;

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (settings.nTable.id !== 'example1') return true;

    var cliente = $('#cc_cliente').val().toLowerCase().trim();
    var estado  = $('#cc_estado').val().toLowerCase();
    var vDesde  = $('#cc_vence_desde').val();
    var vHasta  = $('#cc_vence_hasta').val();

    if (cliente && !data[1].toLowerCase().includes(cliente)) return false;
    if (estado && !data[7].toLowerCase().includes(estado)) return false;

    if (vDesde || vHasta) {
        var rawV  = data[8].replace(/[^0-9\/]/g, '').trim();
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

    dtCarteraC = $('#example1').DataTable({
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
                filename: 'CarteraClientes_Kairos',
                exportOptions: { columns: [0, 1, 2, 3, 4, 5, 7, 8] }
            },
            {
                extend: 'pdf',
                title: '', messageTop: '', messageBottom: '',
                filename: 'CarteraClientes_Kairos',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: { columns: [0, 1, 2, 3, 4, 5, 7, 8] },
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
                                        { text: 'Reporte de Cartera de Clientes', fontSize: 11, bold: true, color: '#1a1d23', margin: [0,2,0,0] },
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
                    tbl.table.widths = [20, '*', 30, 65, 65, 65, 55, 60];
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
            $('#example1 input[type=checkbox][data-toggle="toggle"]').each(function () {
                if (!$(this).data('bs.toggle')) { $(this).bootstrapToggle(); }
            });
        }
    });

    $('#cc_cliente').on('input', function() { dtCarteraC.draw(); });
    $('#cc_estado, #cc_vence_desde, #cc_vence_hasta').on('change input', function() { dtCarteraC.draw(); });
    $('#cc_clear').on('click', function() {
        $('#cc_cliente').val('');
        $('#cc_estado').val('');
        $('#cc_vence_desde, #cc_vence_hasta').val('');
        dtCarteraC.draw();
    });
});

function exportarExcel() { dtCarteraC.button(0).trigger(); }
function exportarPDF()   { dtCarteraC.button(1).trigger(); }

function abrirModalAbono(url, cliente, saldo) {
    $('#formAbono').attr('action', url);
    $('#modalAbonoCliente').text(cliente);
    var fmt = new Intl.NumberFormat('es-CO', {minimumFractionDigits:2, maximumFractionDigits:2}).format(saldo);
    $('#modalAbonoMax').text('$' + fmt);
    $('#modalMontoInput').attr('max', saldo).val('');
    $('#formAbono select[name=metodo_pago]').val('');
    $('#formAbono textarea[name=observacion]').val('');
    $('#modalAbono').modal('show');
}

</script>
@endpush
