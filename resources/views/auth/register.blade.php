<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Registrarse — {{ config('app.name', 'Kairos') }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <div class="auth-container">

        <div class="auth-logo">
            <img src="{{ asset('img/kairosimg.jpeg') }}" alt="Logo Kairos">
        </div>

        <div class="auth-card">
            <p class="auth-card-title">Crear cuenta</p>
            <p class="auth-card-subtitle">Únete a Kairos y gestiona tu negocio</p>

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="auth-field">
                    <label for="name">Nombre completo</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-user"></i>
                        <input id="name" type="text" name="name"
                            value="{{ old('name') }}"
                            placeholder="Tu nombre"
                            class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
                            required autofocus autocomplete="name">
                    </div>
                    @error('name')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="email">Correo electrónico</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-envelope"></i>
                        <input id="email" type="email" name="email"
                            value="{{ old('email') }}"
                            placeholder="correo@ejemplo.com"
                            class="{{ $errors->has('email') ? 'is-invalid' : '' }}"
                            required autocomplete="email">
                    </div>
                    @error('email')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="password">Contraseña</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-lock"></i>
                        <input id="password" type="password" name="password"
                            placeholder="Mínimo 8 caracteres"
                            class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                            required autocomplete="new-password">
                    </div>
                    @error('password')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="password-confirm">Confirmar contraseña</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-lock"></i>
                        <input id="password-confirm" type="password"
                            name="password_confirmation"
                            placeholder="Repite tu contraseña"
                            required autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" class="auth-btn">
                    <i class="fas fa-user-plus"></i>
                    <span>Registrarse</span>
                </button>
            </form>

            <hr class="auth-divider">

            <div class="auth-footer">
                <p class="auth-muted">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
            </div>
        </div>

    </div>
</body>
</html>
