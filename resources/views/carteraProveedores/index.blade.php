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
                    <h3>{{ $indicadores['total'] }}</h3>
                    <p>Total Registros</p>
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
                <div class="stat-mini-icon"><i class="fas fa-adjust"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $indicadores['parciales'] }}</h3>
                    <p>Pago Parcial</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-mini-content">
                    <h3>${{ number_format($indicadores['saldo'], 0, ',', '.') }}</h3>
                    <p>Total por Pagar</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Cartera</h4>
            @include('partials.botones-exportar')
        </div>

        {{-- Filtros --}}
        {{-- Filtros: se aplican en el servidor con la misma consulta que las exportaciones. --}}
        <form class="filter-bar" id="form-filtros" method="GET" action="{{ route('carteraProveedores.index') }}">
            <div class="filter-group">
                <label for="f_q"><i class="fas fa-search"></i> Buscar</label>
                <input type="search" id="f_q" name="q" class="filter-input" maxlength="100"
                       placeholder="Proveedor, NIT o número de compra" value="{{ $filtros['q'] ?? '' }}">
            </div>
            <div class="filter-group">
                <label for="f_estado"><i class="fas fa-toggle-on"></i> Estado</label>
                <select id="f_estado" name="estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="pagado" @selected(($filtros['estado'] ?? '') === 'pagado')>Pagado</option>
                    <option value="parcial" @selected(($filtros['estado'] ?? '') === 'parcial')>Parcial</option>
                    <option value="pendiente" @selected(($filtros['estado'] ?? '') === 'pendiente')>Pendiente</option>
                    <option value="vencida" @selected(($filtros['estado'] ?? '') === 'vencida')>Vencida</option>
                    <option value="anulada" @selected(($filtros['estado'] ?? '') === 'anulada')>Anulada</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="f_vence_desde"><i class="fas fa-calendar-alt"></i> Vence desde</label>
                <input type="date" id="f_vence_desde" name="vence_desde" class="filter-input" value="{{ $filtros['vence_desde'] ?? '' }}">
            </div>
            <div class="filter-group">
                <label for="f_vence_hasta"><i class="fas fa-calendar-alt"></i> Vence hasta</label>
                <input type="date" id="f_vence_hasta" name="vence_hasta" class="filter-input" data-hasta="vence_desde" value="{{ $filtros['vence_hasta'] ?? '' }}">
            </div>
            <button type="submit" class="btn-filter-apply">
                <i class="fas fa-filter"></i> Filtrar
            </button>
            @if($filtros)
            <a href="{{ route('carteraProveedores.index') }}" class="btn-filter-clear">
                <i class="fas fa-times"></i> Limpiar
            </a>
            @endif
        </form>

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

        @include('partials.paginacion', ['paginador' => $cartera_proveedores, 'sufijo' => $filtros ? ' que cumplen el filtro' : ''])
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

$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#example1')) {
        $('#example1').DataTable().destroy();
    }

    // Paginación, filtros y búsqueda los hace el servidor (formulario de arriba).
    // DataTables solo da el estilo de la tabla.
    dtCarteraP = $('#example1').DataTable({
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

</script>
@include('partials.filtros-script')
@endpush
