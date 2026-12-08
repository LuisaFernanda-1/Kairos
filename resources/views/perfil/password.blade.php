@extends('layouts.app')

@section('title', 'Cambiar contraseña')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-key"></i> Cambiar contraseña</h1>
                <p class="page-subtitle">
                    @if($obligatorio)
                        Es su primer ingreso o un administrador le asignó la contraseña: cámbiela para continuar.
                    @else
                        Actualice la contraseña de su cuenta.
                    @endif
                </p>
            </div>
            @unless($obligatorio)
            <div class="col-md-4 text-right">
                <a href="{{ route('home') }}" class="btn-back">
                    <i class="fas fa-arrow-left"></i><span>Volver</span>
                </a>
            </div>
            @endunless
        </div>
    </div>

    @include('layouts.partial.msg')

    <form method="POST" action="{{ route('perfil.password.actualizar') }}" autocomplete="off">
        @csrf
        @method('PUT')

        <div class="form-card">
            <div class="form-card-header">
                <h4 class="form-card-title"><i class="fas fa-lock"></i> Contraseña de {{ auth()->user()->email }}</h4>
            </div>
            <div class="form-card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="form-group-modern">
                            <label class="form-label-modern" for="password_actual">
                                <i class="fas fa-unlock text-secondary"></i> Contraseña actual <span class="required-star">*</span>
                            </label>
                            <input type="password" id="password_actual" name="password_actual" required autocomplete="current-password"
                                   class="form-control form-control-modern @error('password_actual') is-invalid @enderror">
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="form-group-modern">
                            <label class="form-label-modern" for="password">
                                <i class="fas fa-lock text-danger"></i> Nueva contraseña <span class="required-star">*</span>
                            </label>
                            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                                   class="form-control form-control-modern @error('password') is-invalid @enderror">
                            <span class="help-text">Mínimo 8 caracteres, con letras y números.</span>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="form-group-modern">
                            <label class="form-label-modern" for="password_confirmation">
                                <i class="fas fa-lock text-danger"></i> Confirmar nueva contraseña <span class="required-star">*</span>
                            </label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                                   class="form-control form-control-modern">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="action-buttons-container mt-4">
            <button type="submit" class="btn-save-modern">
                <i class="fas fa-save"></i><span>Guardar contraseña</span>
            </button>
        </div>
    </form>

</div>
</div>

<style>
.form-card { background: white; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); overflow: hidden; }
.form-card-header { background: #fff; border-bottom: 2px solid #f3f4f6; border-left: 4px solid #cfa63b; padding: 1.1rem 1.5rem; }
.form-card-title { color: #111827; font-size: 1rem; font-weight: 700; margin: 0; display: flex; align-items: center; }
.form-card-title i { color: #cfa63b; margin-right: 0.45rem; font-size: .9rem; }
.form-card-body { padding: 1.75rem 1.5rem; }
.form-label-modern { font-weight: 600; color: #2c3e50; margin-bottom: 0.5rem; font-size: 0.9rem; display: flex; align-items: center; gap: 0.5rem; }
.required-star { color: #e74c3c; font-weight: 700; }
.form-control-modern { border: 2px solid #e9ecef; border-radius: 8px; padding: 0.6rem 1rem; font-size: 0.9rem; width: 100%; }
.form-control-modern:focus { border-color: #cfa63b; box-shadow: 0 0 0 0.2rem rgba(207,166,59,0.15); outline: none; }
.help-text { display: block; color: #9ca3af; font-size: 0.8rem; margin-top: 0.35rem; }
.action-buttons-container { background: white; padding: 1.25rem 1.5rem; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); display: flex; justify-content: center; }
.btn-save-modern { background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border: none; color: white; padding: 0.75rem 2.25rem; border-radius: 10px; font-weight: 700; font-size: .9rem; display: inline-flex; align-items: center; gap: 0.6rem; cursor: pointer; box-shadow: 0 4px 14px rgba(207,166,59,0.3); }
</style>
@endsection
