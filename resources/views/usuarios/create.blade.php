@extends('layouts.app')

@section('title', 'Nuevo Usuario')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-user-plus"></i> Nuevo Usuario</h1>
                <p class="page-subtitle">Crea una cuenta con acceso al sistema</p>
            </div>
            <div class="col-md-4 text-right">
                <a href="{{ route('usuarios.index') }}" class="btn-back">
                    <i class="fas fa-arrow-left"></i><span>Volver al Listado</span>
                </a>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    <form method="POST" action="{{ route('usuarios.store') }}">
        @csrf
        @include('usuarios.partials.form')
    </form>

</div>
</div>
@endsection
