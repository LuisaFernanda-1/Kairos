@extends('layouts.app')

@section('title', 'Detalle de Cartera Proveedor')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-lg-5">
                <h1 class="page-title">
                    <i class="fas fa-money-check-alt"></i>
                    {{ $carteraProveedor->compra->proveedor->nombre ?? 'Proveedor' }}
                </h1>
                <p class="page-subtitle">Cartera · Compra {{ \App\Models\Compra::formatearNumero($carteraProveedor->compra_id) }}</p>
            </div>
            <div class="col-lg-7">
                <div class="header-actions">
                    <a href="{{ route('carteraProveedores.index') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                    @if($carteraProveedor->compra)
                    <a href="{{ route('compras.show', $carteraProveedor->compra_id) }}" class="btn-back btn-link-cartera-ref">
                        <i class="fas fa-shopping-cart"></i><span>Ver Compra {{ \App\Models\Compra::formatearNumero($carteraProveedor->compra_id) }}</span>
                    </a>
                    @endif
                    @if($carteraProveedor->saldo_pendiente > 0 && ! $carteraProveedor->anulada)
                    <button type="button" class="btn-primary-custom"
                            onclick="modalAbonoCarteraAbrir('{{ route('compras.pagar', $carteraProveedor->compra_id) }}', '{{ addslashes($carteraProveedor->compra->proveedor->nombre ?? 'Proveedor') }}', {{ $carteraProveedor->saldo_pendiente }}, '{{ $carteraProveedor->compra?->fecha_compra ? \Carbon\Carbon::parse($carteraProveedor->compra->fecha_compra)->toDateString() : '' }}')">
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

                    <div class="cp-row">
                        <span>Deuda original</span>
                        <strong>${{ number_format($carteraProveedor->monto_total, 0, ',', '.') }}</strong>
                    </div>
                    <div class="cp-row cp-row-paid">
                        <span>Total abonado</span>
                        <strong>${{ number_format($carteraProveedor->totalAbonado(), 0, ',', '.') }}</strong>
                    </div>
                    <div class="cp-divider"></div>
                    <div class="cp-row cp-row-balance">
                        <span>Saldo pendiente</span>
                        <strong class="{{ $carteraProveedor->saldo_pendiente > 0 ? 'saldo-positivo' : 'saldo-cero' }}">${{ number_format($carteraProveedor->saldo_pendiente, 0, ',', '.') }}</strong>
                    </div>

                    @if($carteraProveedor->fecha_vencimiento)
                    <div class="cp-row {{ $carteraProveedor->estaVencido() ? 'cp-row-overdue' : '' }}">
                        <span><i class="fas fa-calendar-alt mr-1" style="color:#cfa63b;"></i>Vencimiento</span>
                        <strong>{{ $carteraProveedor->fecha_vencimiento->format('d/m/Y') }}</strong>
                    </div>
                    @endif

                    {{-- Progreso --}}
                    @php $p = $carteraProveedor->porcentajePagado(); @endphp
                    <div class="mt-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small style="font-size:.72rem;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.5px;">Progreso de pago</small>
                            <span class="cp-pct">{{ $p }}%</span>
                        </div>
                        <div class="progress" style="height:10px;border-radius:20px;background:#f3f4f6;">
                            <div class="progress-bar {{ $p >= 100 ? 'bg-success' : 'bg-danger' }}"
                                 style="width:{{ $p }}%;border-radius:20px;transition:width 1.2s ease;
                                 {{ ($p > 0 && $p < 100) ? 'background:linear-gradient(90deg,#cfa63b,#e0bf6b)!important;' : '' }}">
                            </div>
                        </div>
                    </div>

                    {{-- Estado --}}
                    @php $est = $carteraProveedor->estadoTexto(); @endphp
                    <div class="text-center mt-4">
                        <span class="cp-estado-badge cp-estado-{{ strtolower($est) }}">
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
            @if(! $carteraProveedor->anulada && $carteraProveedor->saldo_pendiente <= 0)
            <div class="data-card">
                <div style="padding:2rem;text-align:center;">
                    <div class="cp-paid-icon">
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
                    <span class="cp-count-badge">{{ $carteraProveedor->abonos->count() }} abono(s) activo(s)</span>
                </div>
                <div class="data-card-body p-0">
                    @if($carteraProveedor->abonosHistorial->count() > 0)
                    <div class="table-responsive">
                    <table class="table cp-table-abonos mb-0">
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
                            @foreach($carteraProveedor->abonosHistorial as $i => $abono)
                            <tr class="{{ $abono->anulado ? 'cp-row-anulado' : '' }}">
                                <td><span class="cp-num">{{ $i + 1 }}</span></td>
                                <td class="cp-nowrap">
                                    <span class="cp-fecha" title="Registrado el {{ $abono->created_at->format('d/m/Y h:i A') }}">{{ $abono->fechaPagoMostrada()->format('d/m/Y') }}</span>
                                </td>
                                <td>
                                    <span class="cp-monto {{ $abono->anulado ? 'cp-monto-anulado' : '' }}">${{ number_format($abono->monto, 0, ',', '.') }}</span>
                                    @if($abono->anulado)
                                    <span class="cp-anulado-badge d-table mt-1 ml-0"><i class="fas fa-ban"></i> Anulado</span>
                                    @endif
                                </td>
                                <td>
                                    @php $mp = $abono->metodo_pago; @endphp
                                    <span class="cp-metodo cp-metodo-{{ $mp }} {{ $abono->anulado ? 'cp-metodo-anulado' : '' }}">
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
                                    <span class="cp-registrador" title="{{ $abono->registrador->name ?? '' }}">{{ $abono->registrador->name ?? '—' }}</span>
                                </td>
                                <td class="cp-obs-cell">
                                    <small class="text-muted cp-obs" title="{{ $abono->observacion }}">{{ $abono->observacion ?? '—' }}</small>
                                    @if($abono->anulado)
                                    @php $anuladoTxt = 'Anulado por '.($abono->anuladoPor->name ?? '—').' el '.optional($abono->anulado_en)->format('d/m/Y'); @endphp
                                    <small class="d-block cp-anulado-por cp-obs" title="{{ $anuladoTxt }}">{{ $anuladoTxt }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if(!$abono->anulado && auth()->user()->esAdmin())
                                    <form method="POST"
                                          action="{{ route('carteraProveedores.abono.anular', [$carteraProveedor->id, $abono->id]) }}"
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
                                    <span class="cp-monto">${{ number_format($carteraProveedor->totalAbonado(), 0, ',', '.') }}</span>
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
.cp-row { display:flex; justify-content:space-between; align-items:center; padding:.65rem 0; font-size:.88rem; color:#6b7280; border-bottom:1px solid #f3f4f6; }
.cp-row:last-of-type { border-bottom:none; }
.cp-row strong { color:#111827; font-weight:700; font-size:.92rem; }
.cp-row-paid strong { color:#27ae60 !important; }
.cp-divider { height:2px; background:linear-gradient(90deg,#cfa63b,#e0bf6b); border-radius:2px; margin:.4rem 0; }
.cp-row-balance strong { font-size:1.15rem !important; }
.cp-row-overdue { color:#e74c3c !important; }
.cp-row-overdue strong { color:#e74c3c !important; }
.cp-pct { font-size:.78rem; font-weight:700; color:#b8942e; background:rgba(207,166,59,.1); border:1px solid rgba(207,166,59,.2); padding:.15rem .55rem; border-radius:20px; }

/* ── Estado badge ── */
.cp-estado-badge { display:inline-flex; align-items:center; gap:.4rem; padding:.5rem 1.35rem; border-radius:25px; font-size:.88rem; font-weight:700; }
.cp-estado-pagado   { background:rgba(39,174,96,.08);  color:#27ae60; border:1.5px solid rgba(39,174,96,.2); }
.cp-estado-parcial  { background:rgba(207,166,59,.08); color:#b8942e; border:1.5px solid rgba(207,166,59,.2); }
.cp-estado-pendiente{ background:rgba(231,76,60,.08);  color:#e74c3c; border:1.5px solid rgba(231,76,60,.2); }

/* ── Paid icon ── */
.cp-paid-icon { width:68px; height:68px; border-radius:50%; background:rgba(39,174,96,.1); display:flex; align-items:center; justify-content:center; margin:0 auto; }
.cp-paid-icon i { font-size:1.75rem; color:#27ae60; }

/* ── Count badge ── */
.cp-count-badge { background:rgba(207,166,59,.1); color:#b8942e; border:1px solid rgba(207,166,59,.25); font-size:.72rem; font-weight:700; padding:.2rem .65rem; border-radius:20px; }

/* ── Abonos table ── */
.cp-table-abonos { width:100%; border-collapse:collapse; }
.cp-table-abonos thead { background:#f8f9fa; }
.cp-table-abonos thead th { padding:.7rem .75rem; font-size:.72rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.5px; border-bottom:2px solid #e9ecef; white-space:nowrap; }
.cp-table-abonos tbody td { padding:.7rem .75rem; vertical-align:middle; border-bottom:1px solid #f3f4f6; }
.cp-table-abonos tbody tr:hover { background:#fafafa; }

.cp-num   { background:#f3f4f6; color:#6b7280; padding:.2rem .5rem; border-radius:6px; font-weight:700; font-size:.72rem; }
.cp-fecha { color:#1a1d23; font-weight:600; font-size:.8rem; white-space:nowrap; }
.cp-nowrap { white-space:nowrap; }
.cp-registrador { display:inline-block; max-width:120px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; vertical-align:middle; font-size:.82rem; font-weight:500; color:#374151; }
/* Observación ocupa el espacio sobrante y se corta; bajo 140px la tabla hace scroll en vez de aplastarse. */
.cp-obs-cell { width:100%; max-width:0; min-width:140px; }
.cp-obs { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.cp-fecha i { color:#cfa63b; margin-right:.3rem; }
.cp-monto { background:linear-gradient(135deg,#27ae60,#229954); color:white; padding:.28rem .7rem; border-radius:15px; font-weight:700; font-size:.82rem; display:inline-block; white-space:nowrap; }

/* ── Método pills ── */
.cp-metodo { display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .65rem; border-radius:6px; font-size:.75rem; font-weight:600; white-space:nowrap; }
.cp-metodo-efectivo      { background:rgba(39,174,96,.1);  color:#27ae60; }
.cp-metodo-transferencia { background:rgba(99,102,241,.1); color:#6366f1; }
.cp-metodo-cheque        { background:rgba(245,158,11,.1); color:#d97706; }
.cp-metodo-tarjeta       { background:rgba(236,72,153,.1); color:#ec4899; }

/* ── Estado Anulada ── */
.cp-estado-anulada { background:rgba(120,130,140,.08); color:#6b7280; border:1.5px solid rgba(120,130,140,.25); }

/* ── Anulación de abonos ── */
.cp-row-anulado { background:#fafafa !important; }
.cp-row-anulado td { color:#9ca3af; }
.cp-monto-anulado { background:#cbd5e1 !important; text-decoration:line-through; }
.cp-metodo-anulado { opacity:.45; }
.cp-anulado-badge { display:inline-block; margin-left:.35rem; padding:.15rem .45rem; border-radius:5px; background:rgba(231,76,60,.1); color:#e74c3c; font-size:.68rem; font-weight:700; }
.cp-anulado-por { font-size:.7rem; color:#b45309; margin-top:.15rem; font-weight:600; }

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
    'documento'   => 'compra',
])

@endsection
