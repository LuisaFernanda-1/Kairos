<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Orden de Compra #{{ str_pad($compra->id, 6, '0', STR_PAD_LEFT) }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'DejaVu Sans', sans-serif; font-size:10px; color:#1a1a1a; background:#fff; }

.stripe-gold  { height:5px; background:#cfa63b; }
.stripe-dark  { height:3px; background:#1a1d23; }

/* ── HEADER ── */
.header { background:#1a1d23; padding:16px 36px; display:table; width:100%; border-bottom:3px solid #cfa63b; }
.h-logo  { display:table-cell; width:22%; vertical-align:middle; text-align:center; }
.h-logo-frame { display:inline-block; border:2px solid #cfa63b; padding:7px; }
.h-logo-frame img { width:58px; height:58px; display:block; }
.h-empresa { display:table-cell; width:46%; vertical-align:middle; text-align:center; padding:0 14px; border-left:1px solid #2e3340; border-right:1px solid #2e3340; }
.h-marca { font-size:22px; font-weight:900; color:#fff; letter-spacing:6px; text-transform:uppercase; line-height:1; }
.h-marca span { color:#cfa63b; }
.h-subtitulo { font-size:7.5px; color:#cfa63b; letter-spacing:3px; text-transform:uppercase; margin-top:3px; }
.h-datos { font-size:8.5px; color:#9ca3af; margin-top:7px; line-height:1.7; }
.h-datos strong { color:#d1d5db; }
.h-doc { display:table-cell; width:32%; vertical-align:middle; text-align:center; padding-left:14px; }
.doc-tipo { font-size:8px; font-weight:900; text-transform:uppercase; letter-spacing:2px; color:#9ca3af; margin-bottom:5px; }
.doc-num-box { border:2px solid #cfa63b; padding:8px 10px; background:rgba(207,166,59,0.06); }
.doc-num-label { font-size:7px; color:#6b7280; text-transform:uppercase; letter-spacing:1.5px; }
.doc-num-val { font-size:20px; font-weight:900; color:#cfa63b; letter-spacing:2px; margin-top:2px; }
.doc-estado { margin-top:8px; }
.badge-pagado   { display:inline-block; background:#064e3b; color:#6ee7b7; border:1px solid #059669; padding:4px 14px; font-size:8px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; }
.badge-pendiente{ display:inline-block; background:#451a03; color:#fbbf24; border:1px solid #cfa63b; padding:4px 14px; font-size:8px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; }

/* ── EMISOR ── */
.emisor-bar { background:#f9f7f2; border-bottom:1px solid #e9e0cc; padding:7px 36px; display:table; width:100%; }
.emisor-label { display:table-cell; width:18%; font-size:7px; font-weight:900; color:#cfa63b; text-transform:uppercase; letter-spacing:1.5px; vertical-align:middle; }
.emisor-val   { display:table-cell; font-size:9px; color:#4b5563; vertical-align:middle; }
.emisor-resol { display:table-cell; text-align:right; font-size:7.5px; color:#9ca3af; vertical-align:middle; }
.emisor-resol strong { color:#4b5563; }

/* ── INFO SECTION ── */
.info-section { display:table; width:100%; border-bottom:1px solid #e5e7eb; }
.info-left  { display:table-cell; width:60%; padding:14px 36px; vertical-align:top; border-right:1px solid #e5e7eb; }
.info-right { display:table-cell; width:40%; padding:14px 24px; vertical-align:top; }
.info-title { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:2.5px; color:#cfa63b; border-bottom:2px solid #f0e6c8; padding-bottom:5px; margin-bottom:10px; }
.info-row { display:table; width:100%; margin-bottom:5px; }
.info-key { display:table-cell; width:28%; font-size:8px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:0.5px; vertical-align:top; padding-top:1px; }
.info-val { display:table-cell; font-size:10px; color:#111827; font-weight:600; }

/* ── BARRA CONDICION ── */
.cond-bar { background:#1a1d23; padding:9px 36px; display:table; width:100%; border-top:2px solid #cfa63b; border-bottom:2px solid #cfa63b; }
.cond-item { display:table-cell; color:#fff; text-align:center; padding:0 8px; border-right:1px solid #2e3340; }
.cond-item:last-child { border-right:none; }
.cond-lbl { color:#cfa63b; font-weight:700; text-transform:uppercase; letter-spacing:1px; font-size:7px; display:block; margin-bottom:2px; }
.cond-val { font-weight:600; font-size:9.5px; color:#f3f4f6; }

/* ── TABLA ── */
.table-section { padding:14px 36px 0; }
.table-header-label { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:2.5px; color:#cfa63b; margin-bottom:8px; padding-bottom:5px; border-bottom:1px solid #f0e6c8; }
table { width:100%; border-collapse:collapse; }
thead tr.th-dark { background:#1a1d23; }
thead th { padding:9px 8px; color:#fff; font-size:7.5px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; text-align:center; border:1px solid #2e3340; }
thead th.al { text-align:left; }
tr.gold-row td { height:2px; background:#cfa63b; padding:0; border:none; }
tbody tr:nth-child(odd)  { background:#fff; }
tbody tr:nth-child(even) { background:#f9fafb; }
tbody td { padding:8px 8px; font-size:9.5px; color:#374151; text-align:center; border:1px solid #f3f4f6; vertical-align:middle; }
tbody td.al    { text-align:left; font-weight:600; color:#111827; }
tbody td.money { font-weight:700; color:#111827; }

/* ── BOTTOM ── */
.bottom-section { display:table; width:100%; padding:14px 36px; }
.bottom-left  { display:table-cell; width:52%; vertical-align:top; padding-right:18px; }
.bottom-right { display:table-cell; width:48%; vertical-align:top; }

.letras-box { border-left:3px solid #cfa63b; background:#f9f7f2; padding:10px 12px; margin-bottom:10px; }
.letras-title { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; color:#cfa63b; margin-bottom:4px; }
.letras-val   { font-size:9.5px; color:#111827; font-weight:600; font-style:italic; line-height:1.5; }

.obs-box { border:1px solid #f3f4f6; background:#fafafa; padding:10px 12px; }
.obs-title { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; color:#9ca3af; margin-bottom:4px; }
.obs-val  { font-size:9px; color:#6b7280; line-height:1.5; }

.totales-table { width:100%; border-collapse:collapse; }
.totales-table td { padding:7px 12px; font-size:9.5px; border-bottom:1px solid #f3f4f6; }
.t-label { color:#6b7280; font-weight:600; text-transform:uppercase; font-size:8px; letter-spacing:0.5px; width:55%; }
.t-val   { text-align:right; font-weight:700; color:#111827; }
.totales-table tr.iva-row td { background:#fffbf0; }
.totales-table tr.total-final td { background:#1a1d23; border-bottom:none; padding:11px 12px; border-top:2px solid #cfa63b; }
.totales-table tr.total-final .t-label { color:#cfa63b; font-size:9px; font-weight:900; letter-spacing:1px; }
.totales-table tr.total-final .t-val   { color:#fff; font-size:15px; font-weight:900; }

/* ── FIRMAS ── */
.firmas-section { display:table; width:100%; padding:4px 70px 16px; border-top:1px solid #f3f4f6; }
.firma-cell   { display:table-cell; width:45%; text-align:center; }
.firma-spacer { display:table-cell; width:10%; }
.firma-line   { border-top:1px solid #9ca3af; width:85%; margin:44px auto 8px; }
.firma-titulo { font-size:8px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; color:#374151; }
.firma-sub    { font-size:8.5px; color:#9ca3af; margin-top:2px; }

/* ── FOOTER ── */
.footer { background:#1a1d23; padding:10px 36px; display:table; width:100%; border-top:2px solid #cfa63b; }
.footer-left  { display:table-cell; vertical-align:middle; }
.footer-right { display:table-cell; vertical-align:middle; text-align:right; }
.footer-brand { font-size:13px; font-weight:900; color:#fff; letter-spacing:4px; text-transform:uppercase; }
.footer-brand span { color:#cfa63b; }
.footer-slogan { font-size:7px; color:#4b5563; letter-spacing:1.5px; text-transform:uppercase; margin-top:2px; }
.footer-date { font-size:8px; color:#6b7280; }
.footer-ref  { font-size:7px; color:#374151; margin-top:2px; letter-spacing:1px; }
.stripe-bottom { height:4px; background:#cfa63b; }
</style>
</head>
<body>

@php
    $fechaCompra      = \Carbon\Carbon::parse($compra->fecha_compra);
    $esContado        = (bool) $compra->estado;
    $fechaVencimiento = $esContado ? $fechaCompra->copy() : $fechaCompra->copy()->addDays(30);
@endphp

<div class="stripe-gold"></div>

{{-- HEADER --}}
<div class="header">
    <div class="h-logo">
        <div class="h-logo-frame">
            <img src="{{ public_path('img/logo-kairos-pdf.jpg') }}" alt="Kairos">
        </div>
    </div>
    <div class="h-empresa">
        <div class="h-marca">KAI<span>ROS</span></div>
        <div class="h-subtitulo">Performance &amp; Nutrition</div>
        <div class="h-datos">
            <strong>NIT:</strong> {{ config('kairos.nit') }} &nbsp;|&nbsp;
            <strong>Régimen:</strong> {{ config('kairos.regimen') }}<br>
            <strong>Dir:</strong> {{ config('kairos.direccion') }} &nbsp;|&nbsp;
            <strong>Tel:</strong> {{ config('kairos.telefono') }}<br>
            <strong>Email:</strong> {{ config('kairos.email') }}
        </div>
    </div>
    <div class="h-doc">
        <div class="doc-tipo">Orden de Compra</div>
        <div class="doc-num-box">
            <div class="doc-num-label">N° Documento</div>
            <div class="doc-num-val">OC-{{ str_pad($compra->id, 6, '0', STR_PAD_LEFT) }}</div>
        </div>
        <div class="doc-estado">
            @if($compra->estado)
                <span class="badge-pagado">&#10003; Pagado</span>
            @else
                <span class="badge-pendiente">&#9679; Pendiente</span>
            @endif
        </div>
    </div>
</div>

{{-- EMISOR --}}
<div class="emisor-bar">
    <div class="emisor-label">Comprador</div>
    <div class="emisor-val">Kairos Performance &amp; Nutrition &nbsp;|&nbsp; Ocaña, Norte de Santander, Colombia</div>
    <div class="emisor-resol"><strong>Orden N°:</strong> OC-{{ str_pad($compra->id, 6, '0', STR_PAD_LEFT) }} &nbsp;|&nbsp; <strong>Generado por:</strong> {{ $compra->usuario->name ?? 'Sistema' }}</div>
</div>

{{-- INFO PROVEEDOR + DETALLES --}}
<div class="info-section">
    <div class="info-left">
        <div class="info-title">Datos del Proveedor</div>
        <div class="info-row">
            <span class="info-key">Señores</span>
            <span class="info-val">{{ $compra->proveedor->nombre ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">NIT</span>
            <span class="info-val">{{ $compra->proveedor->nit ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Teléfono</span>
            <span class="info-val">{{ $compra->proveedor->telefono ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Correo</span>
            <span class="info-val">{{ $compra->proveedor->correo_electronico ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Dirección</span>
            <span class="info-val">{{ $compra->proveedor->direccion ?? 'N/A' }}</span>
        </div>
    </div>
    <div class="info-right">
        <div class="info-title">Detalles del Documento</div>
        <div class="info-row">
            <span class="info-key">N° Orden</span>
            <span class="info-val" style="color:#cfa63b; font-weight:900;">OC-{{ str_pad($compra->id, 6, '0', STR_PAD_LEFT) }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Fecha</span>
            <span class="info-val">{{ \Carbon\Carbon::parse($compra->fecha_compra)->format('d/m/Y') }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Vencimiento</span>
            <span class="info-val">{{ $fechaVencimiento->format('d/m/Y') }} @if($esContado)<span style="color:#9ca3af; font-weight:400; font-size:8px;"> · Pago de contado</span>@endif</span>
        </div>
        <div class="info-row">
            <span class="info-key">Generado</span>
            <span class="info-val">{{ $compra->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Estado</span>
            <span class="info-val" style="font-weight:900; color:{{ $compra->estado ? '#059669' : '#d97706' }};">
                {{ $compra->estado ? 'PAGADO' : 'PENDIENTE' }}
            </span>
        </div>
    </div>
</div>

{{-- BARRA CONDICIÓN --}}
<div class="cond-bar">
    <div class="cond-item">
        <span class="cond-lbl">Condición de Pago</span>
        <span class="cond-val">{{ $esContado ? 'Contado' : 'Crédito 30 días' }}</span>
    </div>
    <div class="cond-item">
        <span class="cond-lbl">Fecha de Compra</span>
        <span class="cond-val">{{ \Carbon\Carbon::parse($compra->fecha_compra)->format('d/m/Y') }}</span>
    </div>
    <div class="cond-item">
        <span class="cond-lbl">Fecha Vencimiento</span>
        <span class="cond-val">{{ $fechaVencimiento->format('d/m/Y') }}</span>
    </div>
    <div class="cond-item">
        <span class="cond-lbl">Moneda</span>
        <span class="cond-val">COP — Peso Colombiano</span>
    </div>
    <div class="cond-item">
        <span class="cond-lbl">N° Orden</span>
        <span class="cond-val">OC-{{ str_pad($compra->id, 6, '0', STR_PAD_LEFT) }}</span>
    </div>
</div>

{{-- TABLA --}}
<div class="table-section">
    <div class="table-header-label">Detalle de Productos / Mercancías</div>
    <table>
@php
    // Nuevo esquema (con desglose IVA/descuentos) = columnas base_gravable/iva_linea pobladas.
    $esNueva = $compra->subtotal_base !== null;
    $totalBruto = 0; $totalBase = 0; $totalIva = 0; $totalDescLineas = 0; $i = 1;
@endphp
        <thead>
            <tr class="th-dark">
                <th style="width:3%">#</th>
                <th class="al" style="width:26%">Descripción</th>
                <th style="width:7%">Cant.</th>
                <th style="width:11%">V. Unitario</th>
                <th style="width:9%">Desc.</th>
                <th style="width:12%">Base Gravable</th>
                <th style="width:10%">IVA</th>
                <th style="width:12%">V. Total</th>
            </tr>
            <tr class="gold-row"><td colspan="8"></td></tr>
        </thead>
        <tbody>
            @forelse($compra->detallesCompra as $det)
                @php
                    $bruto  = $det->cantidad * $det->precio_unitario;
                    $tipo   = $det->descuento_tipo;
                    $valor  = $det->descuento_valor;
                    $descM  = 0.0;
                    if ($tipo === 'porcentaje') { $descM = round($bruto * (float) $valor / 100, 2); }
                    elseif ($tipo === 'fijo') { $descM = round((float) $valor, 2); }
                    $base = $det->base_gravable;
                    $iva  = $det->iva_linea;
                    $tasa = $det->iva_tasa ?? 0.19;
                    $lineTotal = $esNueva && $base !== null ? round((float) $base + (float) $iva, 2) : $bruto;
                    $totalBruto += $bruto;
                    $totalDescLineas += $descM;
                    if ($esNueva && $base !== null) { $totalBase += (float) $base; $totalIva += (float) $iva; }
                @endphp
                <tr>
                    <td>{{ $i++ }}</td>
                    <td class="al">{{ $det->producto->nombre ?? 'N/A' }}</td>
                    <td>{{ number_format($det->cantidad, 0) }}</td>
                    <td class="money">${{ number_format($det->precio_unitario, 0, ',', '.') }}</td>
                    <td>@if($descM > 0)${{ number_format($descM, 0, ',', '.') }}@else—@endif</td>
                    <td>@if($esNueva && $base !== null)${{ number_format($base, 2, ',', '.') }}@else—@endif</td>
                    <td>@if($esNueva && $base !== null)
                        ${{ number_format($iva, 2, ',', '.') }}@if((float) $tasa > 0)<span style="color:#9ca3af;"> ({{ (float) $tasa * 100 }}%)</span>@endif
                    @else—@endif</td>
                    <td class="money" style="color:#cfa63b;">${{ number_format($lineTotal, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:20px;color:#9ca3af;font-style:italic;">Sin productos registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- BOTTOM --}}
@php
    $totalOrden = (float) $compra->total_compra;
    $baseGravable = (float) ($compra->subtotal_base ?? $totalBruto);
    $ivaTotal = (float) ($compra->iva_total ?? 0);

    // Descuento REAL: diferencia entre el bruto (con IVA incluido) y el total final.
    // NUNCA restar la base gravable (que ya excluye IVA) del bruto, pues inflaba la cifra
    // mezclando bases con y sin IVA (ej. 34000 - 25714.29 = 8285.71 en vez de 3400 real).
    $descuentosTotal = $esNueva ? round($totalBruto - $totalOrden, 2) : 0;

    // Origen del descuento para una etiqueta clara (general / línea / ambos / ninguno).
    $genTipoCompra = $compra->descuento_general_tipo;
    $genValorCompra = $compra->descuento_general_valor;
    $genTiene = $esNueva && !empty($genTipoCompra) && (float) $genValorCompra > 0;
    $lineaTiene = $esNueva && $totalDescLineas > 0;
    if ($genTiene && $lineaTiene) { $descuentoLabel = 'Descuento (línea + general)'; }
    elseif ($genTiene) { $descuentoLabel = 'Descuento General'; }
    elseif ($lineaTiene) { $descuentoLabel = 'Descuentos de Línea'; }
    else { $descuentoLabel = ''; }

    $totalLetras  = \App\Support\NumeroALetras::convertir($totalOrden);
@endphp

<div class="bottom-section">
    <div class="bottom-left">
        <div class="letras-box">
            <div class="letras-title">Valor en Letras</div>
            <div class="letras-val">{{ $totalLetras }}</div>
        </div>
        <div class="obs-box">
            <div class="obs-title">Observaciones</div>
            <div class="obs-val">
                {{ $esContado ? 'Pago de contado. Gracias por su gestión con Kairos.' : 'Orden a crédito 30 días. Vence el ' . $fechaVencimiento->format('d/m/Y') . '. Aplican intereses por mora.' }}
            </div>
        </div>
    </div>
    <div class="bottom-right">
        <table class="totales-table">
            @if($esNueva)
                <tr>
                    <td class="t-label">Subtotal Bruto</td>
                    <td class="t-val">${{ number_format($totalBruto, 2, ',', '.') }}</td>
                </tr>
                @if($descuentosTotal > 0)
                <tr>
                    <td class="t-label">{{ $descuentoLabel }}</td>
                    <td class="t-val" style="color:#dc2626;">-${{ number_format($descuentosTotal, 2, ',', '.') }}</td>
                </tr>
                @if($genTiene && !$lineaTiene)
                <tr>
                    <td class="t-label" style="color:#9ca3af;font-size:8px;padding-top:2px;">Descuento aplicado sobre el total de la orden (no por línea)</td>
                    <td class="t-val" style="color:#9ca3af;font-size:8px;">{{ $genTipoCompra === 'fijo' ? 'Fijo' : $genValorCompra . '%' }}</td>
                </tr>
                @endif
                @endif
                <tr>
                    <td class="t-label">Base Gravable</td>
                    <td class="t-val">${{ number_format($baseGravable, 2, ',', '.') }}</td>
                </tr>
                <tr class="iva-row">
                    <td class="t-label">IVA Descontable</td>
                    <td class="t-val">${{ number_format($ivaTotal, 2, ',', '.') }}</td>
                </tr>
            @endif
            @if((float) $compra->redondeo != 0)
            <tr>
                <td class="t-label">Ajuste al peso</td>
                <td class="t-val">{{ $compra->redondeo < 0 ? '-' : '' }}${{ number_format(abs((float) $compra->redondeo), 2, ',', '.') }}</td>
            </tr>
            @endif
            <tr class="total-final">
                <td class="t-label">Total Orden</td>
                <td class="t-val">${{ number_format($totalOrden, 2, ',', '.') }}</td>
            </tr>
        </table>
    </div>
</div>

{{-- FIRMAS --}}
<div class="firmas-section">
    <div class="firma-cell">
        <div class="firma-line"></div>
        <div class="firma-titulo">Responsable de Compras</div>
        <div class="firma-sub">Kairos — Área de Compras</div>
    </div>
    <div class="firma-spacer"></div>
    <div class="firma-cell">
        <div class="firma-line"></div>
        <div class="firma-titulo">Firma y Sello del Proveedor</div>
        <div class="firma-sub">{{ $compra->proveedor->nombre ?? '' }}</div>
    </div>
</div>

{{-- FOOTER --}}
<div class="footer">
    <div class="footer-left">
        <div class="footer-brand">KAI<span>ROS</span></div>
        <div class="footer-slogan">Performance &amp; Nutrition — Ocaña, Norte de Santander, Colombia</div>
    </div>
    <div class="footer-right">
        <div class="footer-date">Generado: {{ now()->format('d/m/Y H:i') }}</div>
        <div class="footer-ref">OC-{{ str_pad($compra->id, 6, '0', STR_PAD_LEFT) }} &nbsp;|&nbsp; {{ config('kairos.email') }}</div>
    </div>
</div>
<div class="stripe-bottom"></div>

</body>
</html>
