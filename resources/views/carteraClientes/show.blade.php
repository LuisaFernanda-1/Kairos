@extends('layouts.app')

@section('title', 'Detalle de Cartera')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-lg-5">
                <h1 class="page-title">
                    <i class="fas fa-wallet"></i>
                    {{ $cartera_cliente->factura->cliente->nombre ?? 'Cliente' }}
                </h1>
                <p class="page-subtitle">Cartera · Factura {{ $cartera_cliente->factura->numero_formateado ?? \App\Models\Factura::formatearNumero($cartera_cliente->factura_id) }}</p>
            </div>
            <div class="col-lg-7">
                <div class="header-actions">
                    <a href="{{ route('carteraClientes.index') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                    @if($cartera_cliente->factura)
                    <a href="{{ route('facturas.show', $cartera_cliente->factura_id) }}" class="btn-back btn-link-cartera-ref">
                        <i class="fas fa-file-invoice-dollar"></i><span>Ver Factura {{ $cartera_cliente->factura->numero_formateado ?? \App\Models\Factura::formatearNumero($cartera_cliente->factura_id) }}</span>
                    </a>
                    @endif
                    @if($cartera_cliente->saldo_pendiente > 0 && ! $cartera_cliente->anulada)
                    <button type="button" class="btn-primary-custom"
                            onclick="modalAbonoCarteraAbrir('{{ route('facturas.pagar', $cartera_cliente->factura_id) }}', '{{ addslashes($cartera_cliente->factura->cliente->nombre ?? 'Cliente') }}', {{ $cartera_cliente->saldo_pendiente }}, '{{ optional($cartera_cliente->factura?->fecha)->toDateString() }}')">
                        <i class="fas fa-hand-holding-usd"></i><span>Registrar abono</span>
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    <div class="row">

        {{-- ── Columna izquierda: resumen ── --}}
        <div class="col-lg-4 col-xl-3 mb-4">

            {{-- Resumen de deuda --}}
            <div class="data-card mb-4">
                <div class="data-card-header">
                    <h4 class="data-card-title"><i class="fas fa-wallet"></i> Resumen de Deuda</h4>
                </div>
                <div style="padding:1.5rem;">

                    <div class="cc-row">
                        <span>Deuda original</span>
                        <strong>${{ number_format($cartera_cliente->monto_total, 0, ',', '.') }}</strong>
                    </div>
                    <div class="cc-row cc-row-paid">
                        <span>Total abonado</span>
                        <strong>${{ number_format($cartera_cliente->totalAbonado(), 0, ',', '.') }}</strong>
                    </div>
                    <div class="cc-divider"></div>
                    <div class="cc-row cc-row-balance">
                        <span>Saldo pendiente</span>
                        <strong class="{{ $cartera_cliente->saldo_pendiente > 0 ? 'saldo-positivo' : 'saldo-cero' }}">${{ number_format($cartera_cliente->saldo_pendiente, 0, ',', '.') }}</strong>
                    </div>

                    @if($cartera_cliente->fecha_vencimiento)
                    <div class="cc-row {{ $cartera_cliente->estaVencido() ? 'cc-row-overdue' : '' }}">
                        <span><i class="fas fa-calendar-alt mr-1" style="color:#cfa63b;"></i>Vencimiento</span>
                        <strong>{{ $cartera_cliente->fecha_vencimiento->format('d/m/Y') }}</strong>
                    </div>
                    @endif

                    {{-- Progreso --}}
                    @php $p = $cartera_cliente->porcentajePagado(); @endphp
                    <div class="mt-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small style="font-size:.72rem;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.5px;">Progreso de pago</small>
                            <span class="cc-pct">{{ $p }}%</span>
                        </div>
                        <div class="progress" style="height:10px;border-radius:20px;background:#f3f4f6;">
                            <div class="progress-bar {{ $p >= 100 ? 'bg-success' : 'bg-danger' }}"
                                 style="width:{{ $p }}%;border-radius:20px;transition:width 1.2s ease;
                                 {{ ($p > 0 && $p < 100) ? 'background:linear-gradient(90deg,#cfa63b,#e0bf6b)!important;' : '' }}">
                            </div>
                        </div>
                    </div>

                    {{-- Estado --}}
                    @php $est = $cartera_cliente->estadoTexto(); @endphp
                    <div class="text-center mt-4">
                        <span class="cc-estado-badge cc-estado-{{ strtolower($est) }}">
                            @if($est === 'Pagado') <i class="fas fa-check-circle"></i>
                            @elseif($est === 'Parcial') <i class="fas fa-adjust"></i>
                            @elseif($est === 'Anulada') <i class="fas fa-ban"></i>
                            @else <i class="fas fa-clock"></i>
                            @endif
                            {{ $est }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Deuda saldada --}}
            @if(! $cartera_cliente->anulada && $cartera_cliente->saldo_pendiente <= 0)
            <div class="data-card">
                <div style="padding:2rem;text-align:center;">
                    <div class="cc-paid-icon">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <h5 style="color:#27ae60;font-weight:700;margin:.75rem 0 .3rem;">¡Deuda Saldada!</h5>
                    <p class="text-muted" style="font-size:.88rem;margin:0;">Esta cartera está completamente pagada.</p>
                </div>
            </div>
            @endif

        </div>

        {{-- ── Columna derecha: historial ── --}}
        <div class="col-lg-8 col-xl-9 mb-4">
            <div class="data-card">
                <div class="data-card-header">
                    <h4 class="data-card-title"><i class="fas fa-history"></i> Historial de Abonos</h4>
                    <span class="cc-count-badge">{{ $cartera_cliente->abonos->count() }} abono(s) activo(s)</span>
                </div>
                <div class="data-card-body p-0">
                    @if($cartera_cliente->abonosHistorial->count() > 0)
                    <div class="table-responsive">
                    <table class="table cc-table-abonos mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Fecha pago</th>
                                <th>Monto</th>
                                <th>Método</th>
                                <th>Registrado por</th>
                                <th>Observación</th>
                                <th class="text-center" title="Acciones"><i class="fas fa-cogs"></i></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cartera_cliente->abonosHistorial as $i => $abono)
                            <tr class="{{ $abono->anulado ? 'cc-row-anulado' : '' }}">
                                <td><span class="cc-num">{{ $i + 1 }}</span></td>
                                <td class="cc-nowrap">
                                    <span class="cc-fecha" title="Registrado el {{ $abono->created_at->format('d/m/Y h:i A') }}">{{ $abono->fechaPagoMostrada()->format('d/m/Y') }}</span>
                                </td>
                                <td>
                                    <span class="cc-monto {{ $abono->anulado ? 'cc-monto-anulado' : '' }}">${{ number_format($abono->monto, 0, ',', '.') }}</span>
                                    @if($abono->anulado)
                                    <span class="cc-anulado-badge d-table mt-1 ml-0"><i class="fas fa-ban"></i> Anulado</span>
                                    @endif
                                </td>
                                <td>
                                    @php $mp = $abono->metodo_pago; @endphp
                                    <span class="cc-metodo cc-metodo-{{ $mp }} {{ $abono->anulado ? 'cc-metodo-anulado' : '' }}">
                                        @switch($mp)
                                            @case('efectivo')      <i class="fas fa-money-bill-alt"></i> Efectivo @break
                                            @case('transferencia') <i class="fas fa-university"></i> Transferencia @break
                                            @case('cheque')        <i class="fas fa-file-alt"></i> Cheque @break
                                            @case('tarjeta')       <i class="fas fa-credit-card"></i> Tarjeta @break
                                            @default {{ $mp }}
                                        @endswitch
                                    </span>
                                </td>
                                <td>
                                    <span class="cc-registrador" title="{{ $abono->registrador->name ?? '' }}">{{ $abono->registrador->name ?? '—' }}</span>
                                </td>
                                <td class="cc-obs-cell">
                                    <small class="text-muted cc-obs" title="{{ $abono->observacion }}">{{ $abono->observacion ?? '—' }}</small>
                                    @if($abono->anulado)
                                    @php $anuladoTxt = 'Anulado por '.($abono->anuladoPor->name ?? '—').' el '.optional($abono->anulado_en)->format('d/m/Y'); @endphp
                                    <small class="d-block cc-anulado-por cc-obs" title="{{ $anuladoTxt }}">{{ $anuladoTxt }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if(!$abono->anulado && auth()->user()->esAdmin())
                                    <form method="POST"
                                          action="{{ route('carteraClientes.abono.anular', [$cartera_cliente->id, $abono->id]) }}"
                                          class="form-anular-abono" data-monto="${{ number_format($abono->monto, 0, ',', '.') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-mini btn-anular" title="Anular abono" aria-label="Anular abono">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    </form>
                                    @else
                                    <span class="text-muted" style="font-size:.75rem;">—</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background:#f8f9fa;">
                                <td colspan="2" style="padding:.9rem 1rem;text-align:right;font-weight:700;color:#374151;font-size:.84rem;">
                                    Total Abonado:
                                </td>
                                <td style="padding:.9rem 1rem;">
                                    <span class="cc-monto">${{ number_format($cartera_cliente->totalAbonado(), 0, ',', '.') }}</span>
                                </td>
                                <td colspan="4"></td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                    @else
                    <div class="empty-state" style="padding:3.5rem 1rem;">
                        <i class="fas fa-inbox"></i>
                        <p>Sin abonos registrados</p>
                        <small>Los abonos aparecerán aquí una vez registrados</small>
                    </div>
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>
</div>

<style>
/* ── Header ── */
.btn-link-cartera-ref { background:rgba(207,166,59,.08); border-color:#cfa63b; color:#b8942e; font-weight:700; }
.btn-link-cartera-ref:hover { background:#cfa63b; border-color:#cfa63b; color:white; }

/* ── Summary rows ── */
.cc-row { display:flex; justify-content:space-between; align-items:center; padding:.65rem 0; font-size:.88rem; color:#6b7280; border-bottom:1px solid #f3f4f6; }
.cc-row:last-of-type { border-bottom:none; }
.cc-row strong { color:#111827; font-weight:700; font-size:.92rem; }
.cc-row-paid strong { color:#27ae60 !important; }
.cc-divider { height:2px; background:linear-gradient(90deg,#cfa63b,#e0bf6b); border-radius:2px; margin:.4rem 0; }
.cc-row-balance { }
.cc-row-balance strong { font-size:1.15rem !important; }
.cc-row-overdue { color:#e74c3c !important; }
.cc-row-overdue strong { color:#e74c3c !important; }
.cc-pct { font-size:.78rem; font-weight:700; color:#b8942e; background:rgba(207,166,59,.1); border:1px solid rgba(207,166,59,.2); padding:.15rem .55rem; border-radius:20px; }

/* ── Estado badge ── */
.cc-estado-badge { display:inline-flex; align-items:center; gap:.4rem; padding:.5rem 1.35rem; border-radius:25px; font-size:.88rem; font-weight:700; }
.cc-estado-pagado  { background:rgba(39,174,96,.08); color:#27ae60; border:1.5px solid rgba(39,174,96,.2); }
.cc-estado-parcial { background:rgba(207,166,59,.08); color:#b8942e; border:1.5px solid rgba(207,166,59,.2); }
.cc-estado-pendiente { background:rgba(231,76,60,.08); color:#e74c3c; border:1.5px solid rgba(231,76,60,.2); }
.cc-estado-anulada { background:rgba(120,130,140,.08); color:#6b7280; border:1.5px solid rgba(120,130,140,.25); }

/* ── Paid icon ── */
.cc-paid-icon { width:68px; height:68px; border-radius:50%; background:rgba(39,174,96,.1); display:flex; align-items:center; justify-content:center; margin:0 auto; }
.cc-paid-icon i { font-size:1.75rem; color:#27ae60; }

/* ── Count badge ── */
.cc-count-badge { background:rgba(207,166,59,.1); color:#b8942e; border:1px solid rgba(207,166,59,.25); font-size:.72rem; font-weight:700; padding:.2rem .65rem; border-radius:20px; }

/* ── Abonos table ── */
.cc-table-abonos { width:100%; border-collapse:collapse; }
.cc-table-abonos thead { background:#f8f9fa; }
.cc-table-abonos thead th { padding:.7rem .75rem; font-size:.72rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.5px; border-bottom:2px solid #e9ecef; white-space:nowrap; }
.cc-table-abonos tbody td { padding:.7rem .75rem; vertical-align:middle; border-bottom:1px solid #f3f4f6; }
.cc-table-abonos tbody tr:hover { background:#fafafa; }

.cc-num  { background:#f3f4f6; color:#6b7280; padding:.2rem .5rem; border-radius:6px; font-weight:700; font-size:.72rem; }
.cc-fecha { color:#1a1d23; font-weight:600; font-size:.8rem; white-space:nowrap; }
.cc-nowrap { white-space:nowrap; }
.cc-registrador { display:inline-block; max-width:120px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; vertical-align:middle; font-size:.82rem; font-weight:500; color:#374151; }
/* Observación ocupa el espacio sobrante y se corta; bajo 140px la tabla hace scroll en vez de aplastarse. */
.cc-obs-cell { width:100%; max-width:0; min-width:140px; }
.cc-obs { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.cc-fecha i { color:#cfa63b; margin-right:.3rem; }
.cc-monto { background:linear-gradient(135deg,#27ae60,#229954); color:white; padding:.28rem .7rem; border-radius:15px; font-weight:700; font-size:.82rem; display:inline-block; white-space:nowrap; }

/* ── Método pills ── */
.cc-metodo { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .65rem; border-radius:6px; font-size:.75rem; font-weight:600; white-space:nowrap; }
.cc-metodo-efectivo      { background:rgba(39,174,96,.1); color:#27ae60; }
.cc-metodo-transferencia { background:rgba(99,102,241,.1); color:#6366f1; }
.cc-metodo-cheque        { background:rgba(245,158,11,.1); color:#d97706; }
.cc-metodo-tarjeta       { background:rgba(236,72,153,.1); color:#ec4899; }

/* ── Anulación de abonos ── */
.cc-row-anulado { background:#fafafa !important; }
.cc-row-anulado td { color:#9ca3af; }
.cc-monto-anulado { background:#cbd5e1 !important; text-decoration:line-through; }
.cc-metodo-anulado { opacity:.45; }
.cc-anulado-badge { display:inline-block; margin-left:.35rem; padding:.15rem .45rem; border-radius:5px; background:rgba(231,76,60,.1); color:#e74c3c; font-size:.68rem; font-weight:700; }
.cc-anulado-por { font-size:.7rem; color:#b45309; margin-top:.15rem; font-weight:600; }

/* ── Animations ── */
@keyframes fadeUp { from{opacity:0;transform:translateY(12px);} to{opacity:1;transform:none;} }
.data-card { animation:fadeUp .4s ease backwards; }
.col-lg-4 .data-card:first-child { animation-delay:.05s; }
.col-lg-4 .data-card:last-child  { animation-delay:.1s; }
.col-lg-8 .data-card {  animation-delay:.12s; }
</style>
@include('partials.abono-modal', [
    'modalId'     => 'modalAbonoCartera',
    'titulo'      => 'Registrar Abono',
    'entityLabel' => 'Saldo pendiente',
    'documento'   => 'factura',
])

@endsection
