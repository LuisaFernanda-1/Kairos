@extends('layouts.app')

@section('title', 'Detalle de Cliente')

@section('content')
<div class="content-wrapper bg-white">
    <section class="content-header py-4">
        <div class="container-fluid text-center">
            <h1 class="text-uppercase font-weight-bold text-dark mb-0">
                <span class="border-bottom border-warning pb-2">Detalle del Cliente</span>
            </h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card border-dark shadow">
                {{-- Encabezado de tarjeta --}}
                <div class="card-header bg-black text-white py-3">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-user-tie text-warning mr-2"></i>
                        Información del Cliente
                    </h3>
                </div>

                {{-- Cuerpo de tarjeta --}}
                <div class="card-body bg-light">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-2">
                                <strong class="text-dark d-block">Nombre:</strong>
                                <span class="text-muted">{{ $cliente->nombre }}</span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-2">
                                <strong class="text-dark d-block">Nombre del Negocio:</strong>
                                <span class="text-muted">{{ $cliente->nombre_tienda }}</span> <!-- Agregado -->
                            </p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-2">
                                <strong class="text-dark d-block">Teléfono:</strong>
                                <span class="text-muted">{{ $cliente->telefono }}</span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-2">
                                <strong class="text-dark d-block">Correo electrónico:</strong>
                                <span class="text-muted">{{ $cliente->correo_electronico }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-2">
                                <strong class="text-dark d-block">Dirección:</strong>
                                <span class="text-muted">{{ $cliente->direccion }}</span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-0">
                                <strong class="text-dark d-block">Estado:</strong>
                                <span class="badge {{ $cliente->estado ? 'badge-success' : 'badge-danger' }}">
                                    {{ $cliente->estado == 1 ? 'Activo' : 'Inactivo' }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Pie de tarjeta --}}
                <div class="card-footer bg-white border-top border-dark py-3">
                    <div class="d-flex justify-content-between">
                        <a href="{{ url()->previous() }}" class="btn btn-outline-dark">
                            <i class="fas fa-arrow-left mr-2"></i> Volver
                        </a>
                        <a href="{{ route('clientes.edit', $cliente->id) }}" class="btn btn-warning text-dark">
                            <i class="fas fa-edit mr-2"></i> Editar Cliente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection