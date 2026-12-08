<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Factura #{{ str_pad($factura->numero ?? $factura->id, 6, '0', STR_PAD_LEFT) }}</title>
<style>
@include('facturas.pdf.estilos')
</style>
</head>
<body>
@include('facturas.pdf.contenido')
</body>
</html>
