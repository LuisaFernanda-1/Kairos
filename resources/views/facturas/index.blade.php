@extends('layouts.app')

@section('title', 'Listado de Facturas')

@section('content')
<div class="content-wrapper bg-white">
    {{-- Encabezado --}}
    <section class="content-header text-center py-4">
        <div class="container-fluid">
            <h1 class="text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">
                    <i class="fas fa-file-invoice-dollar mr-2"></i>FACTURAS
                </span>
            </h1>
        </div>
    </section>

    @include('layouts.partial.msg')

    <section class="content">
        <div class="container-fluid">
            {{-- Botones superiores --}}
            <div class="row mb-4">
                <div class="col-md-6 text-start">
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-dark border-2">
                        <i class="fas fa-arrow-left mr-2"></i> Volver
                    </a>
                </div>
                <div class="col-md-6 text-end">
                    <a href="{{ route('facturas.create') }}" class="btn btn-warning text-dark">
                        <i class="fas fa-plus mr-2"></i> Nueva Factura
                    </a>
                </div>
            </div>

            {{-- Tabla --}}
            <div class="row">
                <div class="col-12">
                    <div class="card border-dark shadow-lg">
                        <div class="card-header bg-black text-warning py-3 text-center">
                            <h3 class="mb-0">LISTADO DE FACTURAS</h3>
                        </div>

                        <div class="card-body bg-light p-0">
                            <div class="table-responsive">
                                <table id="example1" class="table table-bordered table-striped text-center mb-0">
                                    <thead class="bg-warning text-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Cliente</th>
                                            <th>Fecha</th>
                                            <th>Total</th>
                                            <th>Estado</th>
                                            <th style="min-width: 140px;">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($facturas as $factura)
                                        <tr>
                                            <td>{{ $factura->id }}</td>
                                            <td class="fw-bold">{{ $factura->cliente->nombre }}</td>
                                            <td>{{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y h:i A') }}</td>
                                            <td>${{ number_format($factura->total, 0, ',', '.') }}</td>
                                            <td>
                                                <input data-type="factura" data-id="{{ $factura->id }}"
                                                       class="toggle-class" type="checkbox"
                                                       data-onstyle="success" data-offstyle="danger"
                                                       data-toggle="toggle" data-on="Pagado" data-off="Pendiente"
                                                       {{ $factura->estado ? 'checked' : '' }}
                                                       style="min-width: 100px;">
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-center">
                                                    <a href="{{ route('facturas.show', $factura) }}" 
                                                       class="btn btn-sm btn-info mx-1" title="Ver">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('facturas.pdf', $factura->id) }}" 
                                                       class="btn btn-sm btn-success mx-1" title="Imprimir" target="_blank">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <form action="{{ route('facturas.destroy', $factura) }}" 
                                                          method="POST" onsubmit="return confirm('¿Estás segura de eliminar esta factura?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger mx-1" title="Eliminar">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="card-footer bg-white border-top border-dark text-center">
                            <p class="mb-0 text-muted">
                                <i class="fas fa-info-circle"></i> Mostrando {{ $facturas->count() }} factura(s)
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
