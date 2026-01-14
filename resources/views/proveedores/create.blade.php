@extends('layouts.app')

@section('title', 'Crear Proveedor')

@section('content')
<div class="content-wrapper bg-white">
    <!-- Encabezado con borde dorado -->
    <section class="content-header py-4">
        <div class="container-fluid text-center">
            <h1 class="text-uppercase font-weight-bold text-dark mb-0">
                <span class="border-bottom border-warning pb-2">REGISTRAR NUEVO PROVEEDOR</span>
            </h1>
        </div>
    </section>

    @include('layouts.partial.msg')

    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Tarjeta con sombra y bordes oscuros -->
                    <div class="card border-dark shadow">
                        <!-- Encabezado negro con texto blanco y acento dorado -->
                        <div class="card-header bg-black text-white">
                            <h3 class="mb-0">
                                <i class="fas fa-user-plus text-warning mr-2"></i>
                                FORMULARIO DE REGISTRO
                            </h3>
                        </div>

                        <form method="POST" action="{{ route('proveedores.store') }}">
                            @csrf
                            <!-- Cuerpo de tarjeta con fondo claro -->
                            <div class="card-body bg-light">
                                <div class="row">
                                    <!-- Columna Izquierda -->
                                    <div class="col-md-6">
                                        <!-- Nombre -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Nombre <span class="text-danger">*</span></label>
                                            <input type="text" name="nombre" 
                                                   class="form-control border-dark" 
                                                   placeholder="Ej. Proveedor S.A."
                                                   value="{{ old('nombre') }}" 
                                                   required>
                                        </div>

                                        <!-- Teléfono -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Teléfono</label>
                                            <input type="text" name="telefono" 
                                                   class="form-control border-dark" 
                                                   placeholder="Ej. 3101234567"
                                                   value="{{ old('telefono') }}">
                                        </div>

                                        <!-- Dirección -->
                                        <div class="form-group">
                                            <label class="font-weight-bold text-dark">Dirección</label>
                                            <input type="text" name="direccion" 
                                                   class="form-control border-dark" 
                                                   placeholder="Ej. Calle 10 #5-50"
                                                   value="{{ old('direccion') }}">
                                        </div>
                                    </div>

                                    <!-- Columna Derecha -->
                                    <div class="col-md-6">
                                        <!-- Correo Electrónico -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Correo Electrónico</label>
                                            <input type="email" name="correo_electronico" 
                                                   class="form-control border-dark" 
                                                   placeholder="Ej. proveedor@mail.com"
                                                   value="{{ old('correo_electronico') }}">
                                        </div>

                                        <!-- Estado oculto, activo por defecto -->
                                        <input type="hidden" name="estado" value="1">

                                        <!-- Registrado por usuario autenticado -->
                                        <input type="hidden" name="registrado_por" value="{{ Auth::user()->id }}">
                                    </div>
                                </div>
                            </div>

                            <!-- Pie de tarjeta con botones -->
                            <div class="card-footer bg-white border-top border-dark">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('proveedores.index') }}" class="btn btn-outline-dark border-2">
                                        <i class="fas fa-arrow-left mr-2"></i> Cancelar
                                    </a>
                                    <button type="submit" class="btn btn-warning text-dark font-weight-bold">
                                        <i class="fas fa-save mr-2"></i> Registrar Proveedor
                                    </button>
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