@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-center align-items-center" style="min-height: 90vh;">
    <div class="container bg-light p-4 rounded shadow border" style="max-width: 600px;">
        
        {{-- Título centrado --}}
        <h2 class="text-center text-dark mb-4" style="font-weight: bold;">Registrar Producto</h2>

        <form action="{{ route('productos.store') }}" method="POST">
            @csrf

            {{-- Nombre y Proveedor --}}
            <div class="row mb-3">
                <div class="col-6">
                    <label class="form-label fw-bold text-dark">Nombre</label>
                    <input type="text" name="nombre" class="form-control form-control-sm" value="{{ old('nombre') }}">
                    @error('nombre') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold text-dark">Proveedor</label>
                    <div class="input-group input-group-sm">
                        <select class="form-control select2" name="proveedor_id" id="select-proveedor">
                            <option value="">Seleccione un proveedor</option>
                            @foreach($proveedores as $proveedor)
                                <option value="{{ $proveedor->id }}" {{ old('proveedor_id') == $proveedor->id ? 'selected' : '' }}>
                                    {{ $proveedor->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('proveedor_id') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Precios --}}
            <div class="row mb-3">
                <div class="col-6">
                    <label class="form-label fw-bold text-dark">Precio Compra</label>
                    <input type="text" name="precio_compra" class="form-control form-control-sm" value="{{ old('precio_compra') }}">
                    @error('precio_compra') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold text-dark">Precio Venta 1</label>
                    <input type="text" name="precio_venta1" class="form-control form-control-sm" value="{{ old('precio_venta1') }}">
                    @error('precio_venta1') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-6">
                    <label class="form-label fw-bold text-dark">Precio Venta 2</label>
                    <input type="text" name="precio_venta2" class="form-control form-control-sm" value="{{ old('precio_venta2') }}">
                    @error('precio_venta2') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold text-dark">Precio Venta 3</label>
                    <input type="text" name="precio_venta3" class="form-control form-control-sm" value="{{ old('precio_venta3') }}">
                    @error('precio_venta3') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Stock y Estado --}}
            <div class="row mb-3">
                <div class="col-6">
                    <label class="form-label fw-bold text-dark">Stock Actual</label>
                    <input type="number" name="stockActual" class="form-control form-control-sm" value="{{ old('stockActual') }}">
                    @error('stockActual') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold text-dark">Estado</label>
                    <select name="estado" class="form-select form-select-sm">
                        <option value="1" {{ old('estado') == '1' ? 'selected' : '' }}>Activo</option>
                        <option value="0" {{ old('estado') == '0' ? 'selected' : '' }}>Inactivo</option>
                    </select>
                    @error('estado') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Botones --}}
            <div class="text-center mt-4">
                <a href="{{ route('productos.index') }}" class="btn btn-outline-dark btn-sm me-2">
                    <i class="bi bi-arrow-left-circle"></i> Atrás
                </a>
                <button type="submit" class="btn btn-warning btn-sm">
                    <i class="bi bi-save"></i> Guardar Producto
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
