@extends('layouts.app')

@section('title', 'Listado de Productos')

@section('content')
<div class="content-wrapper bg-white">
    {{-- Encabezado --}}
    <section class="content-header text-center py-4">
        <div class="container-fluid">
            <h1 class="text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">
                    <i class="fas fa-box mr-2"></i>PRODUCTOS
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
                        <i class="fas fa-arrow-left"></i> Salir
                    </a>
                </div>
                <div class="col-md-6 text-end">
                    <a href="{{ route('productos.create') }}" class="btn btn-warning text-dark" title="Nuevo">
                        <i class="fas fa-plus"></i> Nuevo Producto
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
                                <i class="fas fa-list mr-2"></i>LISTADO DE PRODUCTOS
                            </h3>
                        </div>

                        <div class="card-body bg-light p-0">
                            <table id="example1" class="table table-bordered text-center table-striped mb-0">
                                <thead class="bg-warning text-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Precio Compra</th>
                                        <th>Precio Venta 1</th>
                                        <th>Precio Venta 2</th>
                                        <th>Precio Venta 3</th>
                                        <th>Stock Actual</th>
                                        <th>Stock Mínimo</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($productos as $producto)
                                    <tr>
                                        <td>{{ $producto->id }}</td>
                                        <td>{{ $producto->nombre }}</td>
                                        <td>${{ number_format($producto->precio_compra, 0, ',', '.') }}</td>
                                        <td>${{ number_format($producto->precio_venta1, 0, ',', '.') }}</td>
                                        <td>
                                            @if($producto->precio_venta2)
                                                ${{ number_format($producto->precio_venta2, 0, ',', '.') }}
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($producto->precio_venta3)
                                                ${{ number_format($producto->precio_venta3, 0, ',', '.') }}
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td>{{ $producto->stockActual }}</td>
                                        <td>{{ $producto->stockMinimo }}</td>
                                        <td>
                                            <input data-type="producto" data-id="{{ $producto->id }}"
                                                   class="toggle-class" type="checkbox"
                                                   data-onstyle="success" data-offstyle="danger"
                                                   data-toggle="toggle" data-on="Activo" data-off="Inactivo"
                                                   {{ $producto->estado ? 'checked' : '' }}
                                                   style="min-width: 100px;">
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="{{ route('productos.show', $producto) }}"
                                                   class="btn btn-info btn-sm" title="Mostrar">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('productos.edit', $producto) }}"
                                                   class="btn btn-warning btn-sm" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form class="delete-form" action="{{ route('productos.destroy', $producto) }}" method="POST" onsubmit="return confirm('¿Está seguro de eliminar este producto?');">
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

                            {{-- Paginación opcional --}}
                            {{-- {{ $productos->links() }} --}}
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>
@endsection