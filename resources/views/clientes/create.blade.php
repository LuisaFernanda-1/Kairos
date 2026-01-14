@extends('layouts.app')

@section('title', 'Crear Cliente')

@section('content')
<div class="content-wrapper bg-white">
    <!-- Encabezado con borde dorado -->
    <section class="content-header py-4">
        <div class="container-fluid text-center">
            <h1 class="text-uppercase font-weight-bold text-dark mb-0">
                <span class="border-bottom border-warning pb-2">REGISTRAR NUEVO CLIENTE</span>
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

                        <form method="POST" action="{{ route('clientes.store') }}">
                            @csrf
                            <!-- Cuerpo de tarjeta con fondo claro -->
                            <div class="card-body bg-light">
                                <div class="row">
                                    <!-- Columna Izquierda -->
                                    <div class="col-md-6">
                                        <!-- Nombre completo -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Nombre completo <span class="text-danger">*</span></label>
                                            <input type="text" name="nombre" 
                                                   class="form-control border-dark" 
                                                   placeholder="Ej. Juan Pérez"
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
                                        <!-- Nombre del negocio -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Nombre del negocio <span class="text-danger">*</span></label>
                                            <input type="text" name="nombre_tienda" 
                                                   class="form-control border-dark" 
                                                   placeholder="Ej. Tienda El Ahorro"
                                                   value="{{ old('nombre_tienda') }}" 
                                                   required>
                                        </div>

                                        <!-- Correo electrónico -->
                                        <div class="form-group mb-4">
                                            <label class="font-weight-bold text-dark">Correo electrónico</label>
                                            <input type="email" name="correo_electronico" 
                                                   class="form-control border-dark" 
                                                   placeholder="Ej. cliente@mail.com"
                                                   value="{{ old('correo_electronico') }}">
                                        </div>

                                        <!-- NIT -->
                                        <div class="form-group">
                                            <label class="font-weight-bold text-dark">NIT (Documento)</label>
                                            <input type="text" name="nit" 
                                                   class="form-control border-dark" 
                                                   placeholder="Ej. 900123456"
                                                   value="{{ old('nit') }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Campos ocultos -->
                            <input type="hidden" name="estado" value="1">
                            <input type="hidden" name="registrado_por" value="{{ Auth::user()->id }}">

                            <!-- Pie de tarjeta con botones -->
                            <div class="card-footer bg-white border-top border-dark">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('clientes.index') }}" class="btn btn-outline-dark border-2">
                                        <i class="fas fa-arrow-left mr-2"></i> Cancelar
                                    </a>
                                    <button type="submit" class="btn btn-warning text-dark font-weight-bold">
                                        <i class="fas fa-save mr-2"></i> Registrar Cliente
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