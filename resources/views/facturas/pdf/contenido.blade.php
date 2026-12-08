{{-- Cuerpo del PDF de una factura ($factura). Lo usan facturas/pdf y facturas/pdf/lote: no cambiar uno sin el otro. --}}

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
            <strong>Tel:</strong> {{ config('kairos.telefono') }} <br>
            <strong>Email:</strong> {{ config('kairos.email') }}
        </div>
    </div>
    <div class="h-doc">
        <div class="doc-tipo">Factura de Venta</div>
        <div class="doc-num-box">
            <div class="doc-num-label">N° Documento</div>
            <div class="doc-num-val">FV-{{ str_pad($factura->numero ?? $factura->id, 6, '0', STR_PAD_LEFT) }}</div>
        </div>
        <div class="doc-estado">
            @if($factura->anulada)
                <span style="color:#dc2626;font-weight:900;">ANULADA</span>
            @elseif($factura->estado)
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
    @if(config('kairos.resolucion_dian'))
    <div class="emisor-resol"><strong>Res. DIAN:</strong> {{ config('kairos.resolucion_dian') }}</div>
    @endif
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
            <span class="info-val" style="color:#cfa63b; font-weight:900;">FV-{{ str_pad($factura->numero ?? $factura->id, 6, '0', STR_PAD_LEFT) }}</span>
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
        <span class="cond-val">FV-{{ str_pad($factura->numero ?? $factura->id, 6, '0', STR_PAD_LEFT) }}</span>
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
                <th class="al" style="width:28%">Descripción</th>
                <th style="width:6%">Cant.</th>
                <th style="width:11%">V. Unit. (c/IVA)</th>
                <th style="width:9%">Desc.</th>
                <th style="width:14%">Base Gravable</th>
                <th style="width:13%">IVA ({{ \App\Support\Iva::etiqueta($factura->tarifaIva()) }})</th>
                <th style="width:15%">V. Total (c/IVA)</th>
            </tr>
            <tr class="gold-row"><td colspan="8"></td></tr>
        </thead>
        <tbody>
            @php $subtotalBruto = 0; $baseTotal = 0; $ivaTotal = 0; $descTotal = 0; $i = 1; @endphp
            @forelse($factura->detallesFactura as $det)
                @php
                    $lineBruto = $det->cantidad_producto * $det->precio_unitario;
                    $descTipo  = $det->descuento_tipo;
                    $descVal   = $det->descuento_valor;
                    $lineDesc  = 0.0;
                    if ($descTipo === 'porcentaje') { $lineDesc = round($lineBruto * (float) $descVal / 100, 2); }
                    elseif ($descTipo === 'fijo') { $lineDesc = round((float) $descVal, 2); }
                    $lineAjustada = $descTipo ? round($lineBruto - $lineDesc, 2) : $lineBruto;
                    $lineBase  = $det->base_gravable !== null ? (float) $det->base_gravable : round($lineAjustada / (1 + $factura->tarifaIva() / 100), 2);
                    $lineIva   = $det->iva_linea !== null ? (float) $det->iva_linea : round($lineAjustada - $lineBase, 2);
                    $lineTotal = $det->subtotal !== null ? (float) $det->subtotal : $lineAjustada;
                    $subtotalBruto += $lineBruto; $baseTotal += $lineBase; $ivaTotal += $lineIva; $descTotal += $lineDesc;
                @endphp
                <tr>
                    <td>{{ $i++ }}</td>
                    <td class="al">{{ $det->producto->nombre ?? 'N/A' }}</td>
                    <td>{{ number_format($det->cantidad_producto, 0) }}</td>
                    <td class="money">${{ number_format($det->precio_unitario, 2, ',', '.') }}</td>
                    <td>@if($lineDesc > 0)${{ number_format($lineDesc, 2, ',', '.') }}@else—@endif</td>
                    <td>${{ number_format($lineBase, 2, ',', '.') }}</td>
                    <td>${{ number_format($lineIva, 2, ',', '.') }}</td>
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
    $subtotalFinal = $factura->subtotal > 0 ? (float)$factura->subtotal : $baseTotal;
    $iva           = $factura->iva    > 0 ? (float)$factura->iva    : $ivaTotal;
    $totalFinal    = $factura->total  > 0 ? (float)$factura->total  : ($subtotalFinal + $iva);

    $descGeneralMonto = 0.0;
    $genTipo = $factura->descuento_general_tipo;
    $genVal  = $factura->descuento_general_valor;
    if ($genTipo === 'porcentaje') { $descGeneralMonto = round(($subtotalBruto - $descTotal) * (float) $genVal / 100, 2); }
    elseif ($genTipo === 'fijo') { $descGeneralMonto = round((float) $genVal, 2); }
    $descuentosTotal = round($descTotal + $descGeneralMonto, 2);
    $tieneDescuentos = $descuentosTotal > 0;

    $totalLetras  = \App\Support\NumeroALetras::convertir($totalFinal);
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
                <td class="t-label">Subtotal Bruto (c/IVA)</td>
                <td class="t-val">${{ number_format($subtotalBruto, 2, ',', '.') }}</td>
            </tr>
            @if($tieneDescuentos)
            <tr>
                <td class="t-label">Descuento (línea + general)</td>
                <td class="t-val" style="color:#dc2626;">-${{ number_format($descuentosTotal, 2, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <td class="t-label">Base Gravable</td>
                <td class="t-val">${{ number_format($subtotalFinal, 2, ',', '.') }}</td>
            </tr>
            <tr class="iva-row">
                <td class="t-label">IVA ({{ \App\Support\Iva::etiqueta($factura->tarifaIva()) }})</td>
                <td class="t-val">${{ number_format($iva, 2, ',', '.') }}</td>
            </tr>
            @if((float) $factura->redondeo != 0)
            {{-- Centavos que faltan o sobran para que base + IVA (exactos por línea) den el precio anunciado. --}}
            <tr>
                <td class="t-label">Ajuste al peso</td>
                <td class="t-val">{{ $factura->redondeo < 0 ? '-' : '' }}${{ number_format(abs((float) $factura->redondeo), 2, ',', '.') }}</td>
            </tr>
            @endif
            <tr class="total-final">
                <td class="t-label">Total a Pagar</td>
                <td class="t-val">${{ number_format($totalFinal, 2, ',', '.') }}</td>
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
        <div class="footer-ref">FV-{{ str_pad($factura->numero ?? $factura->id, 6, '0', STR_PAD_LEFT) }} &nbsp;|&nbsp; {{ config('kairos.email') }}</div>
    </div>
</div>
<div class="stripe-bottom"></div>

