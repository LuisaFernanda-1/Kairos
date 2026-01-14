@extends('layouts.app')

@section('title', 'Editar Proveedor')

@section('content')
<div class="content-wrapper bg-white">
    <section class="content-header py-4">
        <div class="container-fluid text-center">
            <h1 class="text-uppercase font-weight-bold text-dark mb-0">
                <span class="border-bottom border-warning pb-2">EDITAR PROVEEDOR</span>
            </h1>
        </div>
    </section>

    @include('layouts.partial.msg')

    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card border-dark shadow">
                        <div class="card-header bg-black text-white">
                            <h3 class="mb-0">
                                <i class="fas fa-user-edit text-warning mr-2"></i>
                                FORMULARIO DE EDICIÓN
                            </h3>
                        </div>

                        {{-- VALIDACIÓN DE EXISTENCIA DEL PROVEEDOR --}}
                        @isset($proveedor)
                        <form method="POST" action="{{ route('proveedores.update', $proveedor->id) }}">
                            @csrf
                            @method('PUT')
                            <div class="card-body bg-light">
                                <div class="row">
                                    <!-- Columna izquierda -->
                                    <div class="col-md-6">
                                        <!-- Nombre -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Nombre <span class="text-danger">*</span></label>
                                            <input type="text" name="nombre" class="form-control border-dark" 
                                                value="{{ old('nombre', $proveedor->nombre) }}" required>
                                        </div>

                                        <!-- Teléfono -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Teléfono</label>
                                            <input type="text" name="telefono" class="form-control border-dark" 
                                                value="{{ old('telefono', $proveedor->telefono) }}">
                                        </div>

                                        <!-- Dirección -->
                                        <div class="form-group">
                                            <label class="font-weight-bold text-dark">Dirección</label>
                                            <input type="text" name="direccion" class="form-control border-dark" 
                                                value="{{ old('direccion', $proveedor->direccion) }}">
                                        </div>
                                    </div>

                                    <!-- Columna derecha -->
                                    <div class="col-md-6">
                                        <!-- Correo Electrónico -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Correo Electrónico</label>
                                            <input type="email" name="correo_electronico" class="form-control border-dark" 
                                                value="{{ old('correo_electronico', $proveedor->correo_electronico) }}">
                                        </div>

                                        <!-- Estado -->
                                        <div class="form-group">
                                            <label class="font-weight-bold text-dark">Estado</label>
                                            <select name="estado" class="form-control border-dark" required>
                                                <option value="1" {{ old('estado', $proveedor->estado) == 1 ? 'selected' : '' }}>Activo</option>
                                                <option value="0" {{ old('estado', $proveedor->estado) == 0 ? 'selected' : '' }}>Inactivo</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer bg-white border-top border-dark d-flex justify-content-between">
                                <a href="{{ route('proveedores.index') }}" class="btn btn-outline-dark">
                                    <i class="fas fa-arrow-left mr-2"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-warning text-dark font-weight-bold">
                                    <i class="fas fa-save mr-2"></i> Guardar Cambios
                                </button>
                            </div>
                        </form>
                        @else
                            <div class="card-body">
                                <p class="text-danger">El proveedor no fue encontrado.</p>
                            </div>
                        @endisset
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
