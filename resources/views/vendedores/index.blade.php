@extends('layouts.app')

@section('title', 'Listado de Vendedores')

@section('content')
<div class="content-wrapper bg-white">
    {{-- Encabezado --}}
    <section class="content-header text-center py-4">
        <div class="container-fluid">
            <h1 class="text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">
                    <i class="fas fa-user-tie mr-2"></i>VENDEDORES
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
                    <a href="{{ route('vendedores.create') }}" class="btn btn-warning text-dark">
                        <i class="fas fa-plus mr-2"></i> Nuevo Vendedor
                    </a>
                </div>
            </div>

            {{-- Tabla --}}
            <div class="row">
                <div class="col-12">
                    <div class="card border-dark shadow-lg">
                        <div class="card-header bg-black text-warning py-3 text-center">
                            <h3 class="mb-0">LISTADO DE VENDEDORES</h3>
                        </div>

                        <div class="card-body bg-light p-0">
                            <div class="table-responsive">
                                <table id="example1" class="table table-bordered table-hover text-center mb-0">
                                    <thead class="bg-warning text-dark">
                                        <tr>
                                            <th>#</th>
                                            <th>Nombre</th>
                                            <th>Teléfono</th>
                                            <th>Correo</th>
                                            <th>Fecha Registro</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($vendedores as $index => $vendedor)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td class="fw-bold">{{ $vendedor->nombre }}</td>
                                            <td>{{ $vendedor->telefono }}</td>
                                            <td>{{ $vendedor->correo_electronico }}</td>
                                            <td>{{ $vendedor->fecha_registro->format('d/m/Y') }}</td>
                                            <td>
                                                <input data-type="vendedor" data-id="{{ $vendedor->id }}"
                                                    class="toggle-class" type="checkbox"
                                                    data-onstyle="success" data-offstyle="danger"
                                                    data-toggle="toggle" data-on="Activo" data-off="Inactivo"
                                                    {{ $vendedor->estado ? 'checked' : '' }}
                                                    style="min-width: 100px;">
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-center">
                                                    <a href="{{ route('vendedores.show', $vendedor->id) }}"
                                                        class="btn btn-sm btn-info mx-1" title="Ver">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('vendedores.edit', $vendedor->id) }}"
                                                        class="btn btn-sm btn-warning mx-1" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form class="delete-form" action="{{ route('vendedores.destroy', $vendedor->id) }}" method="POST" onsubmit="return confirm('¿Está seguro de eliminar este vendedor?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Eliminar">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No hay vendedores registrados.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="card-footer bg-white border-top border-dark text-center">
                            <p class="mb-0 text-muted">
                                <i class="fas fa-info-circle"></i> Mostrando {{ $vendedores->count() }} vendedor(es)
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection