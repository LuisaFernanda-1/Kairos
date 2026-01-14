@extends('layouts.app')

@section('title', 'Editar Cliente')

@section('content')
<div class="content-wrapper bg-white">
    <!-- Encabezado mejorado -->
    <section class="content-header py-3">
        <div class="container-fluid text-center">
            <h1 class="text-uppercase text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">EDITAR CLIENTE</span>
            </h1>
        </div>
    </section>

    @include('layouts.partial.msg')

    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <form method="POST" action="{{ route('clientes.update', $cliente->id) }}" class="shadow-lg">
                        @csrf
                        @method('PUT')
                        
                        <!-- Tarjeta con bordes oscuros -->
                        <div class="card border-dark">
                            <!-- Encabezado negro con texto blanco -->
                            <div class="card-header bg-black text-white py-3">
                                <h3 class="card-title mb-0">
                                    <i class="fas fa-user-edit text-warning mr-2"></i>
                                    Información del Cliente
                                </h3>
                            </div>
                            
                            <div class="card-body bg-light">
                                <!-- Sección de datos personales -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <!-- Nombre Cliente -->
                                        <div class="form-group mb-4">
                                            <label class="text-dark font-weight-bold">Nombre Completo</label>
                                            <input type="text" class="form-control border-dark" name="nombre" 
                                                   value="{{ old('nombre', $cliente->nombre) }}" required>
                                        </div>
                                        
                                        <!-- Nombre Negocio/Tienda -->
                                        <div class="form-group mb-4">
                                            <label class="text-dark font-weight-bold">Nombre del Negocio</label>
                                            <input type="text" class="form-control border-dark" name="nombre_tienda"
                                                   value="{{ old('nombre_tienda', $cliente->nombre_tienda) }}" required>
                                            @if(empty($cliente->nombre_tienda))
                                                <small class="text-warning">Complete este campo</small>
                                            @endif
                                        </div>
                                        
                                        <!-- Teléfono -->
                                        <div class="form-group mb-4">
                                            <label class="text-dark font-weight-bold">Teléfono</label>
                                            <input type="text" class="form-control border-dark" name="telefono"
                                                   value="{{ old('telefono', $cliente->telefono) }}">
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <!-- Correo -->
                                        <div class="form-group mb-4">
                                            <label class="text-dark font-weight-bold">Correo Electrónico</label>
                                            <input type="email" class="form-control border-dark" name="correo_electronico"
                                                   value="{{ old('correo_electronico', $cliente->correo_electronico) }}">
                                        </div>
                                        
                                        <!-- Dirección -->
                                        <div class="form-group mb-4">
                                            <label class="text-dark font-weight-bold">Dirección</label>
                                            <input type="text" class="form-control border-dark" name="direccion"
                                                   value="{{ old('direccion', $cliente->direccion) }}">
                                        </div>
                                        
                                        <!-- Estado con estilo mejorado -->
                                        <div class="form-group">
                                            <label class="text-dark font-weight-bold">Estado</label>
                                            <select class="form-control border-dark" name="estado" required>
                                                <option value="1" {{ $cliente->estado == 1 ? 'selected' : '' }}>Activo</option>
                                                <option value="0" {{ $cliente->estado == 0 ? 'selected' : '' }}>Inactivo</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Footer con botones mejorados -->
                            <div class="card-footer bg-white border-top border-dark py-3">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('clientes.index') }}" class="btn btn-outline-dark">
                                        <i class="fas fa-arrow-left mr-2"></i> Cancelar
                                    </a>
                                    <button type="submit" class="btn btn-warning text-dark">
                                        <i class="fas fa-save mr-2"></i> Actualizar Cliente
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection