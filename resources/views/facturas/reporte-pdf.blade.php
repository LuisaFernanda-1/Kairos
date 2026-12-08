<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte de facturas — {{ $periodo }}</title>
@php $cop = fn ($v) => '$'.number_format((float) $v, 0, ',', '.'); @endphp
<style>
@page { margin: 22px 26px 44px; }
/* Sin reset con *: en dompdf también borraría los márgenes de página (@page) y el pie quedaría fuera. */
body { margin:0; font-family:'DejaVu Sans', sans-serif; font-size:8.5px; color:#1a1a1a; }

.stripe-gold { height:4px; background:#cfa63b; }
table.header { width:100%; border-collapse:collapse; background:#1a1d23; border-bottom:3px solid #cfa63b; }
table.header td { padding:12px 14px; vertical-align:middle; }
.h-logo { width:62px; }
.h-logo img { width:52px; height:52px; border:2px solid #cfa63b; padding:3px; }
.h-marca { font-size:18px; font-weight:900; color:#fff; letter-spacing:5px; }
.h-marca span { color:#cfa63b; }
.h-datos { font-size:7.5px; color:#9ca3af; margin-top:4px; line-height:1.6; }
.h-datos strong { color:#d1d5db; }
.h-doc { width:230px; text-align:right; }
.h-titulo { font-size:14px; font-weight:900; color:#cfa63b; text-transform:uppercase; letter-spacing:1.5px; }
.h-generado { font-size:7.5px; color:#9ca3af; margin-top:4px; }

table.filtros { width:100%; border-collapse:collapse; background:#f9f7f2; border-bottom:1px solid #e9e0cc; margin-bottom:10px; }
table.filtros td { padding:7px 14px; border-right:1px solid #e9e0cc; }
table.filtros td:last-child { border-right:none; }
.filtro-lbl { font-size:6.5px; font-weight:900; color:#cfa63b; text-transform:uppercase; letter-spacing:1.5px; display:block; }
.filtro-val { font-size:9.5px; font-weight:700; color:#111827; }

table.datos { width:100%; border-collapse:collapse; }
table.datos thead th { background:#1a1d23; color:#e0bf6b; font-size:7px; font-weight:700; text-transform:uppercase; letter-spacing:.6px; padding:7px 6px; border-bottom:2px solid #cfa63b; }
table.datos td { padding:5px 6px; border-bottom:1px solid #eef0f3; }
table.datos tbody tr:nth-child(even) td { background:#f9fafb; }
.c { text-align:center; }
.r { text-align:right; white-space:nowrap; }
.num { font-weight:700; color:#4f46e5; }
tr.anulada td { color:#9ca3af; }
tr.anulada td.monto { text-decoration:line-through; }
.estado { font-weight:700; font-size:7.5px; text-transform:uppercase; }
.estado-pagado { color:#059669; }
.estado-parcial { color:#b8942e; }
.estado-pendiente { color:#dc2626; }
.estado-anulada { color:#fff; background:#6b7280; padding:1px 5px; }
tfoot td { background:#1a1d23; color:#fff; font-weight:700; padding:8px 6px; border-top:2px solid #cfa63b; }
tfoot td.lbl { color:#cfa63b; text-transform:uppercase; letter-spacing:1px; }
.vacio { text-align:center; padding:24px; color:#9ca3af; font-style:italic; }

.notas { margin-top:10px; font-size:7.5px; color:#6b7280; line-height:1.6; border-left:3px solid #cfa63b; padding:4px 10px; background:#f9f7f2; }

.pie { position:fixed; bottom:-28px; left:0; right:0; height:18px; }
.pie table { width:100%; border-collapse:collapse; border-top:1px solid #e5e7eb; }
.pie td { font-size:7px; color:#9ca3af; padding-top:4px; }
</style>
</head>
<body>

<div class="pie">
    <table><tr>
        <td>{{ config('kairos.nombre') }} · Reporte de facturas · Generado el {{ now()->format('d/m/Y h:i A') }}</td>
        {{-- "Página X de Y" lo estampa FacturaExportacionController con dompdf (a la derecha). --}}
    </tr></table>
</div>

<div class="stripe-gold"></div>
<table class="header"><tr>
    <td class="h-logo"><img src="{{ public_path('img/logo-kairos-pdf.jpg') }}" alt="Kairos"></td>
    <td>
        <div class="h-marca">KAI<span>ROS</span></div>
        <div class="h-datos">
            <strong>{{ config('kairos.nombre') }}</strong> &nbsp;|&nbsp; <strong>NIT:</strong> {{ config('kairos.nit') }} &nbsp;|&nbsp; {{ config('kairos.regimen') }}<br>
            {{ config('kairos.direccion') }} &nbsp;|&nbsp; <strong>Tel:</strong> {{ config('kairos.telefono') }} &nbsp;|&nbsp; {{ config('kairos.email') }}
        </div>
    </td>
    <td class="h-doc">
        <div class="h-titulo">Reporte de facturas</div>
        <div class="h-generado">Generado: {{ now()->format('d/m/Y h:i A') }}</div>
    </td>
</tr></table>

<table class="filtros"><tr>
    <td><span class="filtro-lbl">Período</span><span class="filtro-val">{{ $periodo }}</span></td>
    <td><span class="filtro-lbl">Estado</span><span class="filtro-val">{{ $estado }}</span></td>
    @if($busqueda)
    <td><span class="filtro-lbl">Búsqueda</span><span class="filtro-val">"{{ $busqueda }}"</span></td>
    @endif
    <td><span class="filtro-lbl">Facturas</span><span class="filtro-val">{{ $filas->count() }}</span></td>
</tr></table>

<table class="datos">
    <thead>
        <tr>
            <th class="c">Número</th>
            <th class="c">Fecha</th>
            <th style="text-align:left;">Cliente</th>
            <th class="r">Base</th>
            <th class="r">IVA</th>
            <th class="r">Total</th>
            <th class="r">Abonado</th>
            <th class="r">Saldo</th>
            <th class="c">Estado</th>
        </tr>
    </thead>
    <tbody>
        @forelse($filas as $f)
        <tr class="{{ $f['anulada'] ? 'anulada' : '' }}">
            <td class="c num">{{ $f['numero'] }}</td>
            <td class="c">{{ $f['fecha']->format('d/m/Y') }}</td>
            <td>{{ $f['cliente'] }}</td>
            <td class="r monto">{{ $cop($f['base']) }}</td>
            <td class="r monto">{{ $cop($f['iva']) }}</td>
            <td class="r monto">{{ $cop($f['total']) }}</td>
            <td class="r monto">{{ $cop($f['abonado']) }}</td>
            <td class="r monto">{{ $cop($f['saldo']) }}</td>
            <td class="c">
                @if($f['anulada'])
                    <span class="estado estado-anulada">ANULADA</span>
                @else
                    <span class="estado estado-{{ strtolower($f['estado']) }}">{{ $f['estado'] }}</span>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="9" class="vacio">No hay facturas que cumplan el filtro.</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td class="lbl" colspan="3">Totales · {{ $totales['cantidad'] }} factura(s)</td>
            <td class="r">{{ $cop($totales['base']) }}</td>
            <td class="r">{{ $cop($totales['iva']) }}</td>
            <td class="r">{{ $cop($totales['total']) }}</td>
            <td class="r">{{ $cop($totales['abonado']) }}</td>
            <td class="r">{{ $cop($totales['saldo']) }}</td>
            <td></td>
        </tr>
    </tfoot>
</table>

<div class="notas">
    {{ $notaAnuladas }}<br>
    Abonado: lo pagado de cada factura (incluye las ventas de contado, que se pagan al emitirlas). Valores en pesos colombianos (COP).
</div>

</body>
</html>
