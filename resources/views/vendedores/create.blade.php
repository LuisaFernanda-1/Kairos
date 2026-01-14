@extends('layouts.app')

@section('title', 'Registrar Vendedor')

@section('content')
<div class="content-wrapper bg-white">
    <section class="content-header text-center py-4">
        <div class="container-fluid">
            <h1 class="text-dark font-weight-bold">
                <span class="border-bottom border-warning pb-2">
                    <i class="fas fa-user-plus mr-2"></i>REGISTRAR VENDEDOR
                </span>
            </h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('layouts.partial.msg')

            <div class="card border-dark shadow-lg">
                <div class="card-header bg-black text-warning py-2">
                    <h5 class="mb-0"><i class="fas fa-plus-circle mr-2"></i>Nuevo Vendedor</h5>
                </div>

                <div class="card-body">
                    <form action="{{ route('vendedores.store') }}" method="POST">
                        @csrf

                        <div class="form-group">
                            <label for="nombre" class="text-dark font-weight-bold">Nombre:</label>
                            <input type="text" name="nombre" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="telefono" class="text-dark font-weight-bold">Teléfono:</label>
                            <input type="text" name="telefono" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="correo_electronico" class="text-dark font-weight-bold">Correo electrónico:</label>
                            <input type="email" name="correo_electronico" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="estado" class="text-dark font-weight-bold">Estado:</label>
                            <select name="estado" class="form-control" required>
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>

                        {{-- Botones --}}
                        <div class="text-right mt-4">
                            <a href="{{ route('vendedores.index') }}" class="btn btn-outline-secondary mr-2">
                                <i class="fas fa-arrow-left mr-1"></i> Volver
                            </a>
                            <button type="submit" class="btn btn-outline-warning">
                                <i class="fas fa-save mr-1"></i> Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </section>
</div>
@endsection
