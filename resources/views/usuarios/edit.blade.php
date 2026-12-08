@extends('layouts.app')

@section('title', 'Editar Usuario')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-user-edit"></i> Editar Usuario</h1>
                <p class="page-subtitle">Modifica la cuenta de {{ $usuario->name }}</p>
            </div>
            <div class="col-md-4 text-right">
                <a href="{{ route('usuarios.index') }}" class="btn-back">
                    <i class="fas fa-arrow-left"></i><span>Volver al Listado</span>
                </a>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    <form method="POST" action="{{ route('usuarios.update', $usuario) }}">
        @csrf
        @method('PUT')
        @include('usuarios.partials.form')
    </form>

</div>
</div>
@endsection
