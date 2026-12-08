<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{{ $titulo }}</title>
@php
    $cop = fn ($v) => '$'.number_format((float) $v, 0, ',', '.');
    $celda = function ($v, $tipo) use ($cop) {
        return match ($tipo) {
            'dinero' => $cop($v),
            'fecha' => $v instanceof \Carbon\CarbonInterface ? $v->format('d/m/Y') : $v,
            default => $v,
        };
    };
    $hayTotales = collect($totales)->filter(fn ($t) => $t !== null)->isNotEmpty();
@endphp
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
        <td>{{ config('kairos.nombre') }} · {{ $titulo }} · Generado el {{ now()->format('d/m/Y h:i A') }}</td>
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
        <div class="h-titulo">{{ $titulo }}</div>
        <div class="h-generado">Generado: {{ now()->format('d/m/Y h:i A') }}</div>
    </td>
</tr></table>

<table class="filtros"><tr>
    @foreach($filtros as $etiqueta => $valor)
    <td><span class="filtro-lbl">{{ $etiqueta }}</span><span class="filtro-val">{{ $valor }}</span></td>
    @endforeach
    <td><span class="filtro-lbl">Registros</span><span class="filtro-val">{{ $filas->count() }}</span></td>
</tr></table>

<table class="datos">
    <thead>
        <tr>
            @foreach($columnas as $c)
            <th class="{{ ($c['tipo'] ?? 'texto') === 'dinero' ? 'r' : 'c' }}">{{ $c['titulo'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse($filas as $f)
        <tr class="{{ ($f['_anulada'] ?? false) ? 'anulada' : '' }}">
            @foreach($columnas as $i => $c)
            @php $tipo = $c['tipo'] ?? 'texto'; @endphp
            <td class="{{ $tipo === 'dinero' ? 'r monto' : ($tipo === 'fecha' ? 'c' : '') }}">{{ $celda($f[$i] ?? '', $tipo) }}</td>
            @endforeach
        </tr>
        @empty
        <tr><td colspan="{{ count($columnas) }}" class="vacio">No hay registros que cumplan el filtro.</td></tr>
        @endforelse
    </tbody>
    @if($hayTotales)
    <tfoot>
        <tr>
            @foreach($totales as $i => $t)
            <td class="{{ $t === null ? ($i === 0 ? 'lbl' : '') : 'r' }}">{{ $t === null ? ($i === 0 ? 'Totales' : '') : $cop($t) }}</td>
            @endforeach
        </tr>
    </tfoot>
    @endif
</table>

<div class="notas">
    Los registros anulados aparecen tachados y no suman en los totales. Valores en pesos colombianos (COP).
</div>

</body>
</html>
