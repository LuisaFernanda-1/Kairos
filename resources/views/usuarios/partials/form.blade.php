{{-- Formulario compartido por crear y editar. $usuario es null al crear. --}}
@php
    $editando = isset($usuario);
    $esYo = $editando && $usuario->is(auth()->user());
@endphp

<div class="row">
    <div class="col-12">
        <div class="form-card">
            <div class="form-card-header">
                <h4 class="form-card-title"><i class="fas fa-id-card"></i> Datos de la cuenta</h4>
            </div>
            <div class="form-card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group-modern">
                            <label class="form-label-modern" for="name">
                                <i class="fas fa-user text-primary"></i> Nombre completo <span class="required-star">*</span>
                            </label>
                            <input type="text" id="name" name="name" maxlength="255" required
                                   class="form-control form-control-modern @error('name') is-invalid @enderror"
                                   value="{{ old('name', $usuario->name ?? '') }}"
                                   placeholder="Ej: Ana María Gómez">
                            @error('name')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="form-group-modern">
                            <label class="form-label-modern" for="email">
                                <i class="fas fa-envelope text-warning"></i> Correo electrónico <span class="required-star">*</span>
                            </label>
                            <input type="email" id="email" name="email" maxlength="255" required
                                   class="form-control form-control-modern @error('email') is-invalid @enderror"
                                   value="{{ old('email', $usuario->email ?? '') }}"
                                   placeholder="Ej: ana@kairos.com">
                            @error('email')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="form-group-modern">
                            <label class="form-label-modern" for="rol">
                                <i class="fas fa-user-tag text-info"></i> Rol <span class="required-star">*</span>
                            </label>
                            @if($esYo)
                                {{-- Un administrador no puede quitarse su propio rol. --}}
                                <input type="hidden" name="rol" value="{{ $usuario->rol }}">
                                <select id="rol" class="form-control form-control-modern" disabled>
                                    <option>{{ \App\Models\User::ROLES[$usuario->rol] ?? $usuario->rol }}</option>
                                </select>
                                <span class="help-text">No puede cambiar su propio rol.</span>
                            @else
                                <select id="rol" name="rol" required
                                        class="form-control form-control-modern @error('rol') is-invalid @enderror">
                                    @foreach(\App\Models\User::ROLES as $valor => $nombre)
                                        <option value="{{ $valor }}" {{ old('rol', $usuario->rol ?? \App\Models\User::ROL_USUARIO) === $valor ? 'selected' : '' }}>
                                            {{ $nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="help-text">Los administradores además ven Auditoría y Usuarios.</span>
                            @endif
                            @error('rol')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-card mt-4">
            <div class="form-card-header">
                <h4 class="form-card-title"><i class="fas fa-key"></i> Contraseña</h4>
            </div>
            <div class="form-card-body">
                @if($editando)
                    <p class="help-text mb-3">Déjela en blanco para conservar la contraseña actual.</p>
                @endif
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group-modern">
                            <label class="form-label-modern" for="password">
                                <i class="fas fa-lock text-danger"></i> {{ $editando ? 'Nueva contraseña' : 'Contraseña' }}
                                @unless($editando)<span class="required-star">*</span>@endunless
                            </label>
                            <input type="password" id="password" name="password" minlength="8" autocomplete="new-password"
                                   {{ $editando ? '' : 'required' }}
                                   class="form-control form-control-modern @error('password') is-invalid @enderror">
                            <span class="help-text">Mínimo 8 caracteres.</span>
                            @error('password')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="form-group-modern">
                            <label class="form-label-modern" for="password_confirmation">
                                <i class="fas fa-lock text-danger"></i> Confirmar contraseña
                                @unless($editando)<span class="required-star">*</span>@endunless
                            </label>
                            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password"
                                   {{ $editando ? '' : 'required' }}
                                   class="form-control form-control-modern">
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
            <button type="submit" class="btn-save-modern">
                <i class="fas fa-save"></i>
                <span>{{ $editando ? 'Guardar Cambios' : 'Crear Usuario' }}</span>
            </button>
            <a href="{{ route('usuarios.index') }}" class="btn-cancel-modern">
                <i class="fas fa-times"></i>
                <span>Cancelar</span>
            </a>
        </div>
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
.form-control-modern:disabled { background: #f9fafb; color: #6b7280; }
.error-text { display: block; color: #e74c3c; font-size: 0.85rem; margin-top: 0.4rem; }
.help-text { display: block; color: #9ca3af; font-size: 0.8rem; margin-top: 0.35rem; }
.action-buttons-container { background: white; padding: 1.25rem 1.5rem; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05); display: flex; gap: 0.75rem; justify-content: center; }
.btn-save-modern { background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%); border: none; color: white; padding: 0.75rem 2.25rem; border-radius: 10px; font-weight: 700; font-size: .9rem; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.6rem; cursor: pointer; box-shadow: 0 4px 14px rgba(207,166,59,0.3); }
.btn-save-modern:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(207,166,59,0.4); color: white; }
.btn-cancel-modern { background: white; border: 2px solid #e9ecef; color: #495057; padding: 0.8rem 2.5rem; border-radius: 10px; font-weight: 700; font-size: 1rem; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 0.75rem; text-decoration: none; }
.btn-cancel-modern:hover { background: #e74c3c; border-color: #e74c3c; color: white; transform: translateY(-3px); box-shadow: 0 6px 20px rgba(231,76,60,0.3); text-decoration: none; }
@media (max-width: 768px) { .form-card-body { padding: 1.5rem 1rem; } .action-buttons-container { flex-direction: column; } .btn-save-modern, .btn-cancel-modern { width: 100%; justify-content: center; } }
</style>
