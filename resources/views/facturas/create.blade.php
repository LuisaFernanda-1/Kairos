@extends('layouts.app')

@section('title', 'Crear Factura')

@section('content')
<div class="content-wrapper bg-white">
    <section class="content-header text-center py-4">
        <div class="container-fluid">
            <h1 class="text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">
                    <i class="fas fa-file-invoice-dollar mr-2"></i>CREAR FACTURA
                </span>
            </h1>
        </div>
    </section>

    @include('layouts.partial.msg')

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="card border-dark shadow-lg">
                        <div class="card-header bg-black text-warning py-3">
                            <h3 class="mb-0">
                                <i class="fas fa-plus mr-2"></i>Formulario de Factura
                            </h3>
                        </div>
                        <form method="POST" action="{{ route('facturas.store') }}" id="form-factura">
                            @csrf
                            <div class="card-body bg-light">
                                <div class="row">
                                    <!-- Cliente -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Cliente <span class="text-danger">*</span></label>
                                            <select class="form-control select2" name="cliente_id" id="select-cliente" required>
                                                <option value="">Seleccione un cliente</option>
                                                @foreach($clientes as $cliente)
                                                    <option value="{{ $cliente->id }}">{{ $cliente->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Fecha -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Fecha <span class="text-danger">*</span></label>
                                            <input type="datetime-local" class="form-control" name="fecha" id="fecha"
                                                value="{{ date('Y-m-d\TH:i') }}">
                                        </div>
                                    </div>

                                    <!-- Vendedor -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Vendedor</label>
                                            <select class="form-control select2" name="vendedor_id">
                                                <option value="">Seleccione un vendedor</option>
                                                @foreach($vendedores as $vendedor)
                                                    <option value="{{ $vendedor->id }}">{{ $vendedor->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <h4 class="text-dark font-weight-bold mb-3">Agregar Detalle</h4>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Producto <span class="text-danger">*</span></label>
                                            <select class="form-control select2" id="select-producto">
                                                <option value="">Seleccione producto</option>
                                                @foreach($productos as $producto)
                                                    <option value="{{ $producto->id }}"
                                                        data-precio1="{{ $producto->precio_venta1 }}"
                                                        data-precio2="{{ $producto->precio_venta2 }}"
                                                        data-precio3="{{ $producto->precio_venta3 }}">
                                                        {{ $producto->nombre }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Tipo Precio</label>
                                            <select class="form-control" id="tipo-precio">
                                                <option value="precio1">Precio 1</option>
                                                <option value="precio2">Precio 2</option>
                                                <option value="precio3">Precio 3</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Cantidad</label>
                                            <input type="number" class="form-control" id="cantidad" min="1" value="1">
                                        </div>
                                    </div>

                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Precio Unitario</label>
                                            <input type="number" class="form-control" id="precio-unitario" readonly>
                                        </div>
                                    </div>

                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Subtotal</label>
                                            <input type="number" class="form-control" id="subtotal" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-end">
                                    <button type="button" class="btn btn-primary" id="btn-agregar-detalle">
                                        <i class="fas fa-plus-circle"></i> Agregar Detalle
                                    </button>
                                </div>

                                <div class="table-responsive mt-4">
                                    <table class="table table-bordered bg-white" id="tabla-detalles">
                                        <thead class="bg-warning text-dark text-center">
                                            <tr>
                                                <th>Producto</th>
                                                <th>Cantidad</th>
                                                <th>Precio Unitario</th>
                                                <th>Subtotal</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody id="detalles-body"></tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="3" class="text-right">Total:</th>
                                                <th id="total-general">0.00</th>
                                                <th></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>

                                <hr>

                                <!-- Observaciones -->
                                <div class="form-group mt-3">
                                    <label class="font-weight-bold">Observaciones</label>
                                    <textarea name="observaciones" class="form-control" rows="3"
                                        placeholder="Ingrese cualquier nota u observación adicional..."></textarea>
                                </div>
                            </div>

                            <div class="card-footer bg-white border-top border-dark">
                                <div class="d-flex justify-content-between">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save"></i> Guardar Factura
                                    </button>
                                    <a href="{{ route('facturas.index') }}" class="btn btn-danger">
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script src="{{ asset('backend/dist/js/factura.js') }}"></script>
@endpush
