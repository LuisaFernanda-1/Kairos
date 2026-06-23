<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Factura #{{ str_pad($factura->id, 6, '0', STR_PAD_LEFT) }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'DejaVu Sans', sans-serif; font-size:10px; color:#1a1a1a; background:#fff; }

/* ── FRANJAS ── */
.stripe-gold  { height:5px; background:#cfa63b; }
.stripe-dark  { height:3px; background:#1a1d23; }

/* ── HEADER ── */
.header { background:#1a1d23; padding:18px 36px; display:table; width:100%; border-bottom:3px solid #cfa63b; }
.h-logo  { display:table-cell; width:22%; vertical-align:middle; }
.h-logo img { max-height:60px; max-width:100%; }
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
.info-left  { display:table-cell; width:58%; padding:14px 36px; vertical-align:top; border-right:1px solid #e5e7eb; }
.info-right { display:table-cell; width:42%; padding:14px 24px; vertical-align:top; }
.info-title { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:2.5px; color:#cfa63b; border-bottom:2px solid #f0e6c8; padding-bottom:5px; margin-bottom:10px; }
.info-row   { display:table; width:100%; margin-bottom:5px; }
.info-key   { display:table-cell; width:28%; font-size:8px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:0.5px; vertical-align:top; padding-top:1px; }
.info-val   { display:table-cell; font-size:10px; color:#111827; font-weight:600; }

/* ── BARRA CONDICION ── */
.cond-bar { background:#1a1d23; padding:9px 36px; display:table; width:100%; border-top:2px solid #cfa63b; border-bottom:2px solid #cfa63b; }
.cond-item { display:table-cell; color:#fff; text-align:center; padding:0 8px; border-right:1px solid #2e3340; }
.cond-item:last-child { border-right:none; }
.cond-lbl { color:#cfa63b; font-weight:700; text-transform:uppercase; letter-spacing:1px; font-size:7px; display:block; margin-bottom:2px; }
.cond-val { font-weight:600; font-size:9.5px; color:#f3f4f6; }

/* ── VENDEDOR ── */
.vendedor-bar { background:#fff; border-bottom:1px solid #f3f4f6; padding:8px 36px; display:table; width:100%; }
.v-icon  { display:table-cell; width:2%; vertical-align:middle; }
.v-label { display:table-cell; width:12%; font-size:7.5px; font-weight:900; color:#cfa63b; text-transform:uppercase; letter-spacing:1px; vertical-align:middle; }
.v-nombre { display:table-cell; font-size:10px; font-weight:700; color:#111827; vertical-align:middle; }
.v-contact { display:table-cell; font-size:8.5px; color:#6b7280; text-align:right; vertical-align:middle; }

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

/* ── CUFE / ELECTRÓNICO ── */
.electronic-bar { background:#f0f9ff; border:1px solid #bae6fd; margin:0 36px 12px; padding:9px 14px; display:table; width:calc(100% - 72px); }
.elec-left  { display:table-cell; width:78%; vertical-align:middle; }
.elec-right { display:table-cell; width:22%; vertical-align:middle; text-align:right; }
.elec-title { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; color:#0369a1; margin-bottom:3px; }
.elec-cufe  { font-size:8px; color:#1e40af; font-weight:600; word-break:break-all; }
.elec-fecha { font-size:7.5px; color:#6b7280; margin-top:3px; }
.qr-box { width:52px; height:52px; background:#fff; border:1px solid #cbd5e1; display:inline-block; text-align:center; vertical-align:middle; padding:4px; }
.qr-inner { width:100%; height:100%; background: repeating-linear-gradient(0deg,#1e40af,#1e40af 2px,#fff 2px,#fff 4px); opacity:0.25; }
.elec-badge { font-size:6.5px; color:#0369a1; font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-top:3px; display:block; }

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

<div class="stripe-gold"></div>

{{-- HEADER --}}
<div class="header">
    <div class="h-logo">
        <img src="{{ public_path('img/kairosimg.jpeg') }}" alt="Kairos">
    </div>
    <div class="h-empresa">
        <div class="h-marca">KAI<span>ROS</span></div>
        <div class="h-subtitulo">Performance &amp; Nutrition</div>
        <div class="h-datos">
            <strong>NIT:</strong> En trámite &nbsp;|&nbsp;
            <strong>Régimen:</strong> Simplificado<br>
            <strong>Dir:</strong> Ocaña, Norte de Santander &nbsp;|&nbsp;
            <strong>Tel:</strong> — <br>
            <strong>Email:</strong> kairos@gmail.com
        </div>
    </div>
    <div class="h-doc">
        <div class="doc-tipo">Factura de Venta</div>
        <div class="doc-num-box">
            <div class="doc-num-label">N° Documento</div>
            <div class="doc-num-val">FV-{{ str_pad($factura->id, 6, '0', STR_PAD_LEFT) }}</div>
        </div>
        <div class="doc-estado">
            @if($factura->estado)
                <span class="badge-pagado">&#10003; Pagado</span>
            @else
                <span class="badge-pendiente">&#9679; Pendiente</span>
            @endif
        </div>
    </div>
</div>

{{-- EMISOR --}}
<div class="emisor-bar">
    <div class="emisor-label">Emisor</div>
    <div class="emisor-val">Kairos Performance &amp; Nutrition &nbsp;|&nbsp; Ocaña, Norte de Santander, Colombia</div>
    <div class="emisor-resol"><strong>Res. DIAN:</strong> En trámite &nbsp;|&nbsp; Rango: 000001 – 999999</div>
</div>

{{-- INFO: CLIENTE + DETALLES DOC --}}
<div class="info-section">
    <div class="info-left">
        <div class="info-title">&#128100; Datos del Cliente</div>
        <div class="info-row">
            <span class="info-key">Señores</span>
            <span class="info-val">{{ $factura->cliente->nombre ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">NIT / CC</span>
            <span class="info-val">{{ $factura->cliente->nit ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Teléfono</span>
            <span class="info-val">{{ $factura->cliente->telefono ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Correo</span>
            <span class="info-val">{{ $factura->cliente->correo_electronico ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Dirección</span>
            <span class="info-val">{{ $factura->cliente->direccion ?? 'N/A' }}</span>
        </div>
    </div>
    <div class="info-right">
        <div class="info-title">&#128203; Detalles del Documento</div>
        <div class="info-row">
            <span class="info-key">N° Factura</span>
            <span class="info-val" style="color:#cfa63b; font-weight:900;">FV-{{ str_pad($factura->id, 6, '0', STR_PAD_LEFT) }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Fecha</span>
            <span class="info-val">{{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y') }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Vencimiento</span>
            <span class="info-val">
                {{ $factura->estado ? 'Contado — Inmediato' : \Carbon\Carbon::parse($factura->fecha)->addDays(30)->format('d/m/Y') }}
            </span>
        </div>
        <div class="info-row">
            <span class="info-key">Generado</span>
            <span class="info-val">{{ $factura->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="info-row">
            <span class="info-key">Estado</span>
            <span class="info-val" style="font-weight:900; color:{{ $factura->estado ? '#059669' : '#d97706' }};">
                {{ $factura->estado ? 'PAGADO' : 'PENDIENTE' }}
            </span>
        </div>
    </div>
</div>

{{-- BARRA CONDICIÓN --}}
<div class="cond-bar">
    <div class="cond-item">
        <span class="cond-lbl">Condición de Pago</span>
        <span class="cond-val">{{ $factura->estado ? 'Contado' : 'Crédito 30 días' }}</span>
    </div>
    <div class="cond-item">
        <span class="cond-lbl">Fecha Emisión</span>
        <span class="cond-val">{{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y') }}</span>
    </div>
    <div class="cond-item">
        <span class="cond-lbl">Fecha Vencimiento</span>
        <span class="cond-val">{{ $factura->estado ? 'Contado' : \Carbon\Carbon::parse($factura->fecha)->addDays(30)->format('d/m/Y') }}</span>
    </div>
    <div class="cond-item">
        <span class="cond-lbl">Moneda</span>
        <span class="cond-val">COP — Peso Colombiano</span>
    </div>
    <div class="cond-item">
        <span class="cond-lbl">N° Factura</span>
        <span class="cond-val">FV-{{ str_pad($factura->id, 6, '0', STR_PAD_LEFT) }}</span>
    </div>
</div>

{{-- VENDEDOR --}}
@if($factura->vendedor)
<div class="vendedor-bar">
    <span class="v-label">Atendido por</span>
    <span class="v-nombre">{{ $factura->vendedor->nombre }}</span>
    <span class="v-contact">
        {{ $factura->vendedor->telefono ?? '' }}
        @if($factura->vendedor->correo_electronico)
            &nbsp;&nbsp;{{ $factura->vendedor->correo_electronico }}
        @endif
    </span>
</div>
@endif

{{-- TABLA --}}
<div class="table-section">
    <div class="table-header-label">Detalle de Productos / Servicios</div>
    <table>
        <thead>
            <tr class="th-dark">
                <th style="width:4%">#</th>
                <th class="al" style="width:38%">Descripción</th>
                <th style="width:8%">Unid.</th>
                <th style="width:10%">Cant.</th>
                <th style="width:14%">V. Unitario</th>
                <th style="width:10%">Desc.</th>
                <th style="width:16%">V. Total</th>
            </tr>
            <tr class="gold-row"><td colspan="7"></td></tr>
        </thead>
        <tbody>
            @php $subtotalBruto = 0; $i = 1; @endphp
            @forelse($factura->detallesFactura as $det)
                @php $sub = $det->cantidad_producto * $det->precio_unitario; $subtotalBruto += $sub; @endphp
                <tr>
                    <td>{{ $i++ }}</td>
                    <td class="al">{{ $det->producto->nombre ?? 'N/A' }}</td>
                    <td>UND</td>
                    <td>{{ number_format($det->cantidad_producto, 0) }}</td>
                    <td class="money">${{ number_format($det->precio_unitario, 0, ',', '.') }}</td>
                    <td>$0</td>
                    <td class="money" style="color:#cfa63b;">${{ number_format($sub, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:20px;color:#9ca3af;font-style:italic;">Sin productos registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- BOTTOM --}}
@php
    $subtotalFinal = $factura->subtotal > 0 ? (float)$factura->subtotal : $subtotalBruto;
    $iva           = $factura->iva    > 0 ? (float)$factura->iva    : round($subtotalFinal * 0.19, 2);
    $totalFinal    = $factura->total  > 0 ? (float)$factura->total  : ($subtotalFinal + $iva);

    function numeroALetrasFactura($n) {
        $n = (int) round($n);
        $u = ['','UN','DOS','TRES','CUATRO','CINCO','SEIS','SIETE','OCHO','NUEVE',
              'DIEZ','ONCE','DOCE','TRECE','CATORCE','QUINCE','DIECISÉIS','DIECISIETE','DIECIOCHO','DIECINUEVE'];
        $d = ['','','VEINTE','TREINTA','CUARENTA','CINCUENTA','SESENTA','SETENTA','OCHENTA','NOVENTA'];
        $c = ['','CIENTO','DOSCIENTOS','TRESCIENTOS','CUATROCIENTOS','QUINIENTOS','SEISCIENTOS','SETECIENTOS','OCHOCIENTOS','NOVECIENTOS'];
        if ($n==0) return 'CERO'; if ($n==100) return 'CIEN'; if ($n==1000) return 'MIL'; if ($n==1000000) return 'UN MILLÓN';
        $r='';
        if ($n>=1000000) { $m=(int)($n/1000000); $r.=($m==1?'UN MILLÓN ':numeroALetrasFactura($m).' MILLONES '); $n%=1000000; }
        if ($n>=1000)    { $k=(int)($n/1000);    $r.=($k==1?'MIL ':numeroALetrasFactura($k).' MIL '); $n%=1000; }
        if ($n>=100)     { $r.=$c[(int)($n/100)].' '; $n%=100; }
        if ($n>=20)      { $r.=$d[(int)($n/10)]; if ($n%10>0) $r.=' Y '.$u[$n%10]; $r.=' '; }
        elseif ($n>0)    { $r.=$u[$n].' '; }
        return trim($r);
    }
    $totalLetras = numeroALetrasFactura($totalFinal) . ' PESOS M/CTE';
    $cufe = strtoupper(md5('FV-'.str_pad($factura->id,6,'0',STR_PAD_LEFT).'-'.$factura->created_at->format('Ymd')));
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
                @if($factura->observaciones)
                    {{ $factura->observaciones }}
                @else
                    {{ $factura->estado ? 'Pago de contado. Gracias por su compra en Kairos.' : 'Factura a crédito 30 días. Vence el ' . \Carbon\Carbon::parse($factura->fecha)->addDays(30)->format('d/m/Y') . '. Aplican intereses por mora.' }}
                @endif
            </div>
        </div>
    </div>
    <div class="bottom-right">
        <table class="totales-table">
            <tr>
                <td class="t-label">Subtotal (sin IVA)</td>
                <td class="t-val">${{ number_format($subtotalFinal, 0, ',', '.') }}</td>
            </tr>
            <tr class="iva-row">
                <td class="t-label">IVA (19%)</td>
                <td class="t-val">${{ number_format($iva, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="t-label">Descuentos</td>
                <td class="t-val">$0</td>
            </tr>
            <tr class="total-final">
                <td class="t-label">Total a Pagar</td>
                <td class="t-val">${{ number_format($totalFinal, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>
</div>

{{-- FIRMAS --}}
<div class="firmas-section">
    <div class="firma-cell">
        <div class="firma-line"></div>
        <div class="firma-titulo">Firma Autorizada</div>
        <div class="firma-sub">{{ $factura->vendedor->nombre ?? 'Kairos — Área de Ventas' }}</div>
    </div>
    <div class="firma-spacer"></div>
    <div class="firma-cell">
        <div class="firma-line"></div>
        <div class="firma-titulo">Firma del Cliente / Recibido</div>
        <div class="firma-sub">{{ $factura->cliente->nombre ?? '' }}</div>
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
        <div class="footer-ref">FV-{{ str_pad($factura->id, 6, '0', STR_PAD_LEFT) }} &nbsp;|&nbsp; kairos@gmail.com</div>
    </div>
</div>
<div class="stripe-bottom"></div>

</body>
</html>
