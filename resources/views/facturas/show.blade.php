}@extends('layouts.app')

@section('title', 'Detalle de Factura')

@section('content')
<div class="content-wrapper bg-white">
    <section class="content-header text-center py-4">
        <div class="container-fluid">
            <h1 class="text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">
                    <i class="fas fa-receipt mr-2"></i>DETALLE DE FACTURA
                </span>
            </h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">

            {{-- Datos del Cliente --}}
            <div class="card border-dark shadow-lg mb-4">
                <div class="card-header bg-black text-warning py-2">
                    <h5 class="mb-0"><i class="fas fa-user mr-2"></i>DATOS DEL CLIENTE</h5>
                </div>
                <div class="card-body bg-light">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nombre:</strong> {{ $factura->cliente->nombre ?? 'N/A' }}</p>
                            <p><strong>Dirección:</strong> {{ $factura->cliente->direccion ?? 'N/A' }}</p>
                            <p><strong>Teléfono:</strong> {{ $factura->cliente->telefono ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>NIT:</strong> {{ $factura->cliente->nit ?? 'N/A' }}</p>
                            <p><strong>Correo:</strong> {{ $factura->cliente->correo_electronico ?? 'N/A' }}</p>
                            <p><strong>Fecha:</strong> {{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y h:i A') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Datos del Vendedor y Observaciones --}}
            <div class="card border-dark shadow-lg mb-4">
                <div class="card-header bg-black text-warning py-2">
                    <h5 class="mb-0"><i class="fas fa-user-tie mr-2"></i>VENDEDOR Y OBSERVACIONES</h5>
                </div>
                <div class="card-body bg-light">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Vendedor:</strong> {{ $factura->vendedor->nombre ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Observaciones:</strong><br>{{ $factura->observaciones ?? 'Sin observaciones' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Detalles de la Factura --}}
            <div class="card border-dark shadow-lg mb-4">
                <div class="card-header bg-black text-warning py-2">
                    <h5 class="mb-0"><i class="fas fa-list-alt mr-2"></i>DETALLES DE LA FACTURA</h5>
                </div>
                <div class="card-body bg-white p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped text-center mb-0">
                            <thead class="bg-warning text-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                    <th>Precio Unitario</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $total = 0; @endphp
                                @foreach($factura->detallesFactura as $i => $detalle)
                                    @php
                                        $subtotal = $detalle->cantidad_producto * $detalle->precio_unitario;
                                        $total += $subtotal;
                                    @endphp
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $detalle->producto->nombre }}</td>
                                        <td>{{ $detalle->cantidad_producto }}</td>
                                        <td>${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                                        <td>${{ number_format($subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td colspan="4" class="text-right text-dark">Total:</td>
                                    <td class="text-dark">${{ number_format($total, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Botones --}}
            <div class="d-flex justify-content-between">
                <a href="{{ route('facturas.index') }}" class="btn btn-outline-dark border-2">
                    <i class="fas fa-arrow-left mr-1"></i> Volver
                </a>
                <a href="{{ route('facturas.pdf', $factura->id) }}" class="btn btn-warning text-dark">
                    <i class="fas fa-file-pdf mr-1"></i> Ver PDF
                </a>
            </div>

        </div>
    </section>
</div>
@endsection
