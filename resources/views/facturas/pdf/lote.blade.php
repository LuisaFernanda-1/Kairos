<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Facturas — {{ $periodo }}</title>
<style>
@include('facturas.pdf.estilos')
.factura-pagina { page-break-after: always; }
.factura-pagina:last-child { page-break-after: auto; }
</style>
</head>
<body>
{{-- Cada factura completa en su propia página, con la misma plantilla del PDF individual. --}}
@foreach($facturas as $factura)
<div class="factura-pagina">
@include('facturas.pdf.contenido', ['factura' => $factura])
</div>
@endforeach
</body>
</html>
