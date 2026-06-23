@extends('layouts.app')

@section('title', 'Editar Vendedor')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title"><i class="fas fa-user-edit"></i> Editar Vendedor</h1>
                <p class="page-subtitle">Modifica la información del vendedor #{{ str_pad($vendedor->id, 4, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="col-md-4 text-right">
                <a href="{{ route('vendedores.index') }}" class="btn-back">
                    <i class="fas fa-arrow-left"></i><span>Volver al Listado</span>
                </a>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    <form method="POST" action="{{ route('vendedores.update', $vendedor) }}">
        @csrf
        @method('PUT')

        {{-- Información del Vendedor --}}
        <div class="row">
            <div class="col-12">
                <div class="form-card">
                    <div class="form-card-header">
                        <h4 class="form-card-title">
                            <i class="fas fa-user-tie"></i>
                            Información del Vendedor
                        </h4>
                    </div>
                    <div class="form-card-body">
                        <div class="row">
                            <!-- Nombre -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-user text-primary"></i>
                                        Nombre Completo
                                        <span class="required-star">*</span>
                                    </label>
                                    <input type="text"
                                           name="nombre"
                                           class="form-control form-control-modern @error('nombre') is-invalid @enderror"
                                           value="{{ old('nombre', $vendedor->nombre) }}"
                                           placeholder="Ej: Juan Pérez García"
                                           required>
                                    @error('nombre')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Teléfono -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-phone text-success"></i>
                                        Teléfono
                                    </label>
                                    <input type="text"
                                           name="telefono"
                                           class="form-control form-control-modern @error('telefono') is-invalid @enderror"
                                           value="{{ old('telefono', $vendedor->telefono) }}"
                                           placeholder="Ej: 3101234567">
                                    @error('telefono')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Correo Electrónico -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-envelope text-warning"></i>
                                        Correo Electrónico
                                    </label>
                                    <input type="email"
                                           name="correo_electronico"
                                           class="form-control form-control-modern @error('correo_electronico') is-invalid @enderror"
                                           value="{{ old('correo_electronico', $vendedor->correo_electronico) }}"
                                           placeholder="Ej: vendedor@email.com">
                                    @error('correo_electronico')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <!-- Estado -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-toggle-on text-info"></i>
                                        Estado
                                        <span class="required-star">*</span>
                                    </label>
                                    <select name="estado"
                                            class="form-control form-control-modern @error('estado') is-invalid @enderror"
                                            required>
                                        <option value="1" {{ old('estado', $vendedor->estado) == 1 ? 'selected' : '' }}>Activo</option>
                                        <option value="0" {{ old('estado', $vendedor->estado) == 0 ? 'selected' : '' }}>Inactivo</option>
                                    </select>
                                    @error('estado')
                                        <span class="error-text">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Campos Ocultos --}}
        <input type="hidden" name="fecha_registro" value="{{ $vendedor->fecha_registro->format('Y-m-d') }}">
        <input type="hidden" name="registrado_por" value="{{ $vendedor->registrado_por }}">

        {{-- Botones de Acción --}}
        <div class="row mt-4 mb-4">
            <div class="col-12">
                <div class="action-buttons-container">
                    <button type="submit" class="btn-save-modern">
                        <i class="fas fa-save"></i>
                        <span>Guardar Cambios</span>
                    </button>
                    <a href="{{ route('vendedores.index') }}" class="btn-cancel-modern">
                        <i class="fas fa-times"></i>
                        <span>Cancelar</span>
                    </a>
                </div>
            </div>
        </div>

    </form>

</div>
</div>

<style>
.form-card { background: white; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); overflow: hidden; margin-bottom: 0; }
.form-card-header { background: #fff; border-bottom: 2px solid #f3f4f6; border-left: 4px solid #cfa63b; padding: 1.1rem 1.5rem; }
.form-card-title { color: #111827; font-size: 1rem; font-weight: 700; margin: 0; display: flex; align-items: center; }
.form-card-title i { color: #cfa63b; margin-right: 0.45rem; font-size: .9rem; }
.form-card-body { padding: 1.75rem 1.5rem; }
.form-label-modern { font-weight: 600; color: #2c3e50; margin-bottom: 0.5rem; font-size: 0.9rem; display: flex; align-items: center; gap: 0.5rem; }
.required-star { color: #e74c3c; font-weight: 700; }
.form-control-modern { border: 2px solid #e9ecef; border-radius: 8px; padding: 0.6rem 1rem; font-size: 0.9rem; transition: all 0.3s ease; width: 100%; }
.form-control-modern:focus { border-color: #cfa63b; box-shadow: 0 0 0 0.2rem rgba(207,166,59,0.15); outline: none; }
.error-text { display: block; color: #e74c3c; font-size: 0.85rem; margin-top: 0.4rem; }
.action-buttons-container { background: white; padding: 1.25rem 1.5rem; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); display: flex; gap: 0.75rem; justify-content: center; }
.btn-save-modern { background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border: none; color: white; padding: 0.75rem 2.25rem; border-radius: 10px; font-weight: 700; font-size: .9rem; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.6rem; cursor: pointer; box-shadow: 0 4px 14px rgba(207,166,59,0.3); }
.btn-save-modern:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(207,166,59,0.4); color: white; }
.btn-cancel-modern { background: white; border: 2px solid #e9ecef; color: #495057; padding: 0.8rem 2.5rem; border-radius: 10px; font-weight: 700; font-size: 1rem; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 0.75rem; text-decoration: none; }
.btn-cancel-modern:hover { background: #e74c3c; border-color: #e74c3c; color: white; transform: translateY(-3px); box-shadow: 0 6px 20px rgba(231,76,60,0.3); text-decoration: none; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
@media (max-width: 768px) { .form-card-body { padding: 1.5rem 1rem; } .action-buttons-container { flex-direction: column; } .btn-save-modern, .btn-cancel-modern { width: 100%; justify-content: center; } }
</style>
@endsection
