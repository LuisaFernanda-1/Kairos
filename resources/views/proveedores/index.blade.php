@extends('layouts.app')

@section('title', 'Listado de Proveedores')

@section('content')
<div class="content-wrapper bg-white">
    {{-- Encabezado --}}
    <section class="content-header text-center py-4">
        <div class="container-fluid">
            <h1 class="text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">
                    <i class="fas fa-truck mr-2"></i>PROVEEDORES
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
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-dark border-2" title="Salir">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
                <div class="col-md-6 text-end">
                    <a href="{{ route('proveedores.create') }}" class="btn btn-warning text-dark" title="Nuevo">
                        <i class="fas fa-plus"></i> Nuevo Proveedor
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
                                <i class="fas fa-list mr-2"></i>LISTADO DE PROVEEDORES
                            </h3>
                        </div>

                        <div class="card-body bg-light p-0">
                            <div class="table-responsive">
                                <table id="example1" class="table table-bordered text-center table-striped mb-0">
                                    <thead class="bg-warning text-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre</th>
                                            <th>Teléfono</th>
                                            <th>Correo</th>
                                            <th>Dirección</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($proveedores as $proveedor)
                                        <tr>
                                            <td>{{ $proveedor->id }}</td>
                                            <td class="font-weight-bold">{{ $proveedor->nombre }}</td>
                                            <td>{{ $proveedor->telefono }}</td>
                                            <td>{{ $proveedor->correo_electronico }}</td>
                                            <td>{{ $proveedor->direccion }}</td>
                                            <td>
                                                <input data-type="proveedor" data-id="{{ $proveedor->id }}"
                                                       class="toggle-class" type="checkbox"
                                                       data-onstyle="success" data-offstyle="danger"
                                                       data-toggle="toggle" data-on="Activo" data-off="Inactivo"
                                                       {{ $proveedor->estado ? 'checked' : '' }}
                                                       style="min-width: 100px;">
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-center gap-1">
                                                    <a href="{{ route('proveedores.show', $proveedor) }}"
                                                       class="btn btn-info btn-sm" title="Mostrar">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('proveedores.edit', $proveedor) }}"
                                                       class="btn btn-warning btn-sm" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form class="delete-form" action="{{ route('proveedores.destroy', $proveedor) }}" 
                                                          method="POST" onsubmit="return confirm('¿Está seguro de eliminar este proveedor?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Eliminar">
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
                        <div class="card-footer bg-white border-top border-dark text-center">
                            <p class="mb-0 text-muted">
                                <i class="fas fa-info-circle"></i> Mostrando {{ $proveedores->count() }} proveedor(es)
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection