<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura #{{ str_pad($factura->id, 6, '0', STR_PAD_LEFT) }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 13px;
            margin: 40px;
            color: #000000;
            background-color: #ffffff;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header img {
            width: 100px;
            border-radius: 50%;
            margin-bottom: 10px;
        }

        .header h1 {
            font-size: 24px;
            color: #c49b0d;
            margin-bottom: 5px;
        }

        .header h3 {
            font-size: 16px;
            font-weight: normal;
            margin: 0;
            color: #555;
        }

        .header .factura-label {
            margin-top: 10px;
            font-size: 18px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
            border-top: 2px solid #c49b0d;
            display: inline-block;
            padding-top: 5px;
        }

        .info, .totales {
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .info p, .totales p {
            margin: 4px 0;
            color: #000;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 13px;
        }

        th, td {
            border: 1px solid #dee2e6;
            padding: 8px;
            text-align: center;
        }

        th {
            background-color: #343a40;
            color: #ffffff;
        }

        td {
            background-color: #ffffff;
            color: #000000;
        }

        td.descripcion {
            text-align: left;
        }

        .totales p {
            font-size: 14px;
            font-weight: bold;
            text-align: right;
            color: #000000;
        }

        .firma {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }

        .firma div {
            width: 45%;
            text-align: center;
        }

        .firma-linea {
            margin-top: 50px;
            border-top: 1px solid #c49b0d;
            width: 80%;
            margin-left: auto;
            margin-right: auto;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            font-size: 11px;
            color: #888;
        }
    </style>
</head>
<body>

    <div class="header">
        <img src="{{ public_path('img/kairosimg.jpeg') }}" alt="Logo Kairos">
        <h1>KAIROS</h1>
        <h3>Pasión por la excelencia</h3>
        <div class="factura-label">Factura de Venta</div>
    </div>

    <div class="info">
        <p><strong>Factura N°:</strong> {{ str_pad($factura->id, 6, '0', STR_PAD_LEFT) }}</p>
        <p><strong>Fecha de emisión:</strong> {{ $factura->created_at->format('d/m/Y H:i') }}</p>
        <p><strong>Cliente:</strong> {{ $factura->cliente->nombre ?? 'N/A' }}</p>
        <p><strong>NIT:</strong> {{ $factura->cliente->nit ?? 'N/A' }}</p>
        <p><strong>Dirección:</strong> {{ $factura->cliente->direccion ?? 'N/A' }}</p>
        <p><strong>Vendedor:</strong> {{ $factura->vendedor->nombre ?? 'N/A' }}</p>
        <p><strong>Observaciones:</strong> {{ $factura->observaciones ?? 'Ninguna' }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Valor unitario</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($factura->detallesFactura as $detalle)
                <tr>
                    <td>{{ $detalle->producto->id ?? 'N/A' }}</td>
                    <td class="descripcion">{{ $detalle->producto->nombre ?? 'Producto no disponible' }}</td>
                    <td>{{ $detalle->cantidad_producto }}</td>
                    <td>$ {{ number_format($detalle->precio_unitario ?? 0, 0, ',', '.') }}</td>
                    <td>$ {{ number_format($detalle->subtotal ?? 0, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">No hay productos en esta factura.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totales">
        <p>Total a pagar: $ {{ number_format($factura->total, 0, ',', '.') }}</p>
    </div>

    <div class="firma">
        <div>
            <div class="firma-linea"></div>
            <p>Firma del Emisor</p>
        </div>
        <div>
            <div class="firma-linea"></div>
            <p>Firma del Cliente</p>
        </div>
    </div>

    <div class="footer">
        <p>Gracias por su preferencia — Kairos</p>
    </div>

</body>
</html>
