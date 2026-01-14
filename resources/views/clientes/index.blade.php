@extends('layouts.app')

@section('title', 'Listado de Clientes')

@section('content')
<div class="content-wrapper bg-white">
    {{-- Encabezado con borde dorado --}}
    <section class="content-header text-center py-4">
        <div class="container-fluid">
            <h1 class="text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">
                    <i class="fas fa-users mr-2"></i>CLIENTES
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
                    <a href="{{ route('clientes.create') }}" class="btn btn-warning text-dark">
                        <i class="fas fa-user-plus mr-2"></i> Nuevo Cliente
                    </a>
                </div>
            </div>

            {{-- Tabla --}}
            <div class="row">
                <div class="col-12">
                    <div class="card border-dark shadow-lg">
                        {{-- Encabezado de tabla negro con texto dorado --}}
                        <div class="card-header bg-black text-warning py-3">
                            <h3 class="mb-0 text-center">
                                <i class="fas fa-list mr-2"></i>LISTADO DE CLIENTES
                            </h3>
                        </div>

                        <div class="card-body bg-light p-0">
                            <div class="table-responsive">
                                <table id="example1" class="table table-bordered table-hover mb-0">
                                    <thead class="bg-warning text-dark">
                                        <tr>
                                            <th class="align-middle"><i class="fas fa-hashtag"></i> ID</th>
                                            <th class="align-middle"><i class="fas fa-user"></i> NOMBRE</th>
                                            <th class="align-middle"><i class="fas fa-id-card"></i> DOCUMENTO</th>
                                            <th class="align-middle"><i class="fas fa-phone"></i> TELÉFONO</th>
                                            <th class="align-middle"><i class="fas fa-map-marker-alt"></i> DIRECCIÓN</th>
                                            <th class="align-middle"><i class="fas fa-envelope"></i> CORREO</th>
                                            <th class="align-middle"><i class="fas fa-power-off"></i> ESTADO</th>
                                            <th class="align-middle" style="width: 150px;"><i class="fas fa-cogs"></i> ACCIONES</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($clientes as $cliente)
                                        <tr>
                                            <td class="align-middle">{{ $cliente->id }}</td>
                                            <td class="align-middle font-weight-bold">{{ $cliente->nombre }}</td>
                                            <td class="align-middle">{{ $cliente->nit }}</td>
                                            <td class="align-middle">{{ $cliente->telefono }}</td>
                                            <td class="align-middle">{{ $cliente->direccion }}</td>
                                            <td class="align-middle">{{ $cliente->correo_electronico }}</td>
                                            <td class="align-middle">
                                                <input data-type="cliente" data-id="{{ $cliente->id }}"
                                                       class="toggle-class" type="checkbox"
                                                       data-onstyle="success" data-offstyle="danger"
                                                       data-toggle="toggle" data-on="Activo" data-off="Inactivo"
                                                       {{ $cliente->estado ? 'checked' : '' }}
                                                       style="min-width: 100px;">
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex justify-content-center">
                                                    <a href="{{ route('clientes.show', $cliente) }}" 
                                                       class="btn btn-sm btn-info mx-1" title="Ver">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('clientes.edit', $cliente) }}" 
                                                       class="btn btn-sm btn-warning mx-1" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('clientes.destroy', $cliente) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger mx-1" 
                                                                title="Eliminar" onclick="return confirm('¿Está seguro?')">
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

                        {{-- Pie de tabla --}}
                        <div class="card-footer bg-white border-top border-dark">
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <p class="mb-0 text-muted">
                                        <i class="fas fa-info-circle"></i> Mostrando {{ $clientes->count() }} cliente(s)
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection