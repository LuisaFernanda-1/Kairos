<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Confirmar contraseña — {{ config('app.name', 'Kairos') }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <div class="auth-container">

        <div class="auth-logo">
            <img src="{{ asset('img/logo-kairos-web.jpg') }}" alt="Logo Kairos">
        </div>

        <div class="auth-card">

            <div class="auth-icon-hero">
                <i class="fas fa-user-shield"></i>
            </div>

            <p class="auth-card-title">Confirma tu identidad</p>
            <p class="auth-card-subtitle">
                Por seguridad, ingresa tu contraseña actual para continuar.
            </p>

            <form method="POST" action="{{ route('password.confirm') }}">
                @csrf

                <div class="auth-field">
                    <label for="password">Contraseña actual</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-lock"></i>
                        <input id="password" type="password" name="password"
                            placeholder="Tu contraseña"
                            class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                            required autocomplete="current-password">
                    </div>
                    @error('password')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="auth-btn">
                    <i class="fas fa-unlock-alt"></i>
                    <span>Confirmar contraseña</span>
                </button>
            </form>

            <hr class="auth-divider">

            <div class="auth-footer">
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                @endif
                <a href="{{ route('login') }}">
                    <i class="fas fa-arrow-left" style="font-size:0.75rem;"></i>
                    Volver a iniciar sesión
                </a>
            </div>

        </div>
    </div>
</body>
</html>
