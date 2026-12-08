@extends('layouts.app')

@section('title', 'Editar Proveedor')

@section('content')
<div class="content-wrapper">

    <div class="content-header">
        <div class="container-fluid">
            <div class="page-header-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="page-title">
                            <i class="fas fa-truck"></i>
                            Editar Proveedor
                        </h1>
                        <p class="page-subtitle">
                            Modifica la información del proveedor #{{ str_pad($proveedor->id, 4, '0', STR_PAD_LEFT) }}
                        </p>
                    </div>
                    <div class="col-md-4 text-right">
                        <a href="{{ route('proveedores.index') }}" class="btn btn-back">
                            <i class="fas fa-arrow-left"></i>
                            <span>Volver al Listado</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    <section class="content">
        <div class="container-fluid">
            <form method="POST" action="{{ route('proveedores.update', $proveedor) }}">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-12">
                        <div class="form-card">
                            <div class="form-card-header">
                                <h4 class="form-card-title">
                                    <i class="fas fa-truck"></i>
                                    Información del Proveedor
                                </h4>
                            </div>
                            <div class="form-card-body">
                                <div class="row">

                                    <!-- Nombre -->
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-building text-primary"></i>
                                                Nombre del Proveedor
                                                <span class="required-star">*</span>
                                            </label>
                                            <input type="text"
                                                   name="nombre"
                                                   class="form-control form-control-modern @error('nombre') is-invalid @enderror"
                                                   value="{{ old('nombre', $proveedor->nombre) }}"
                                                   placeholder="Ej: Distribuidora ABC"
                                                   required>
                                            @error('nombre')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- NIT -->
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-id-card text-success"></i>
                                                NIT
                                            </label>
                                            <input type="text"
                                                   name="nit"
                                                   class="form-control form-control-modern @error('nit') is-invalid @enderror"
                                                   value="{{ old('nit', $proveedor->nit) }}"
                                                   placeholder="Ej: 900123456-1">
                                            @error('nit')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Tipo de Persona -->
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-users text-primary"></i>
                                                Tipo de Persona
                                                <span class="required-star">*</span>
                                            </label>
                                            <select name="tipo_persona"
                                                    class="form-control form-control-modern @error('tipo_persona') is-invalid @enderror"
                                                    required>
                                                <option value="Natural" {{ old('tipo_persona', $proveedor->tipo_persona) == 'Natural' ? 'selected' : '' }}>Natural</option>
                                                <option value="Jurídica" {{ old('tipo_persona', $proveedor->tipo_persona ?? 'Jurídica') == 'Jurídica' ? 'selected' : '' }}>Jurídica</option>
                                            </select>
                                            @error('tipo_persona')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Régimen Tributario -->
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-file-alt text-warning"></i>
                                                Régimen Tributario
                                                <span class="required-star">*</span>
                                            </label>
                                            <select name="regimen_tributario"
                                                    class="form-control form-control-modern @error('regimen_tributario') is-invalid @enderror"
                                                    required>
                                                @foreach(['Responsable de IVA','No responsable de IVA','Régimen Simple de Tributación','Gran Contribuyente'] as $reg)
                                                    <option value="{{ $reg }}" {{ old('regimen_tributario', $proveedor->regimen_tributario) == $reg ? 'selected' : '' }}>{{ $reg }}</option>
                                                @endforeach
                                            </select>
                                            @error('regimen_tributario')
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
                                                   value="{{ old('telefono', $proveedor->telefono) }}"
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
                                                   value="{{ old('correo_electronico', $proveedor->correo_electronico) }}"
                                                   placeholder="Ej: proveedor@email.com">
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
                                                <option value="1" {{ old('estado', $proveedor->estado) == 1 ? 'selected' : '' }}>Activo</option>
                                                <option value="0" {{ old('estado', $proveedor->estado) == 0 ? 'selected' : '' }}>Inactivo</option>
                                            </select>
                                            @error('estado')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Dirección -->
                                    <div class="col-md-8 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-map-marker-alt text-danger"></i>
                                                Dirección
                                            </label>
                                            <input type="text"
                                                   name="direccion"
                                                   class="form-control form-control-modern @error('direccion') is-invalid @enderror"
                                                   value="{{ old('direccion', $proveedor->direccion) }}"
                                                   placeholder="Ej: Calle 10 #5-50, Bodega 3">
                                            @error('direccion')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Municipio -->
                                    <div class="col-md-4 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-city text-info"></i>
                                                Municipio
                                            </label>
                                            <input type="text"
                                                   name="municipio"
                                                   class="form-control form-control-modern @error('municipio') is-invalid @enderror"
                                                   value="{{ old('municipio', $proveedor->municipio) }}"
                                                   placeholder="Ej: Ocaña">
                                            @error('municipio')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Plazo de crédito -->
                                    <div class="col-md-4 mb-3">
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-calendar-check text-warning"></i>
                                                Plazo de crédito (días)
                                                <span class="required-star">*</span>
                                            </label>
                                            <input type="number"
                                                   name="plazo_credito_dias"
                                                   min="0" max="365" step="1" required
                                                   class="form-control form-control-modern @error('plazo_credito_dias') is-invalid @enderror"
                                                   value="{{ old('plazo_credito_dias', $proveedor->plazo_credito_dias) }}">
                                            <small class="text-muted">Las compras a crédito vencen a los días indicados.</small>
                                            @error('plazo_credito_dias')
                                                <span class="error-text">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4 mb-4">
                    <div class="col-12">
                        <div class="action-buttons-container">
                            <button type="submit" class="btn btn-save-modern">
                                <i class="fas fa-save"></i>
                                <span>Guardar Cambios</span>
                            </button>
                            <a href="{{ route('proveedores.index') }}" class="btn btn-cancel-modern">
                                <i class="fas fa-times"></i>
                                <span>Cancelar</span>
                            </a>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </section>
</div>

<style>
.form-card { background: white; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); overflow: hidden; margin-bottom: 0; animation: fadeIn 0.5s ease-out; }
.form-card-header { background: #fff; border-bottom: 2px solid #f3f4f6; border-left: 4px solid #cfa63b; padding: 1.1rem 1.5rem; }
.form-card-title { color: #111827; font-size: 1rem; font-weight: 700; margin: 0; display: flex; align-items: center; }
.form-card-title i { color: #cfa63b; margin-right: 0.45rem; font-size: .9rem; }
.form-card-body { padding: 1.75rem 1.5rem; }
.form-label-modern { font-weight: 600; color: #2c3e50; margin-bottom: 0.5rem; font-size: 0.9rem; display: flex; align-items: center; gap: 0.5rem; }
.required-star { color: #e74c3c; font-weight: 700; }
.form-control-modern { border: 2px solid #e9ecef; border-radius: 8px; padding: 0.6rem 1rem; font-size: 0.9rem; transition: all 0.3s ease; }
.form-control-modern:focus { border-color: #cfa63b; box-shadow: 0 0 0 0.2rem rgba(207, 166, 59, 0.15); }
.form-control-modern.is-invalid { border-color: #e74c3c; }
.error-text { display: block; color: #e74c3c; font-size: 0.85rem; margin-top: 0.5rem; }
.action-buttons-container { background: white; padding: 1.25rem 1.5rem; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); display: flex; gap: 0.75rem; justify-content: center; }
.btn-save-modern { background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border: none; color: white; padding: 0.75rem 2.25rem; border-radius: 10px; font-weight: 700; font-size: .9rem; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.6rem; box-shadow: 0 4px 14px rgba(207,166,59,0.3); }
.btn-save-modern:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(207,166,59,0.4); color: white; }
.btn-cancel-modern { background: white; border: 2px solid #e9ecef; color: #495057; padding: 0.8rem 2.5rem; border-radius: 10px; font-weight: 700; font-size: 1rem; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 0.75rem; }
.btn-cancel-modern:hover { background: #e74c3c; border-color: #e74c3c; color: white; transform: translateY(-3px); box-shadow: 0 6px 20px rgba(231, 76, 60, 0.3); text-decoration: none; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
@media (max-width: 768px) { .form-card-body { padding: 1.5rem 1rem; } .action-buttons-container { flex-direction: column; } .btn-save-modern, .btn-cancel-modern { width: 100%; justify-content: center; } }
</style>
@endsection
