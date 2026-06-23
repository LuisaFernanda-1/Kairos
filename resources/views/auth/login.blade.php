<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar sesión — {{ config('app.name', 'Kairos') }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <div class="auth-container">

        <div class="auth-logo">
            <img src="{{ asset('img/kairosimg.jpeg') }}" alt="Logo Kairos">
        </div>

        <div class="auth-card">
            <p class="auth-card-title">Bienvenido de nuevo</p>
            <p class="auth-card-subtitle">Inicia sesión en tu cuenta Kairos</p>

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="auth-field">
                    <label for="email">Correo electrónico</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-envelope"></i>
                        <input id="email" type="email" name="email"
                            value="{{ old('email') }}"
                            placeholder="correo@ejemplo.com"
                            class="{{ $errors->has('email') ? 'is-invalid' : '' }}"
                            required autofocus autocomplete="email">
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
                            placeholder="Tu contraseña"
                            class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                            required autocomplete="current-password">
                    </div>
                    @error('password')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-check-row">
                    <input type="checkbox" id="remember" name="remember"
                        {{ old('remember') ? 'checked' : '' }}>
                    <label for="remember">Recordar sesión</label>
                </div>

                <button type="submit" class="auth-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Iniciar sesión</span>
                </button>
            </form>

            <hr class="auth-divider">

            <div class="auth-footer">
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                @endif
                <p class="auth-muted">¿No tienes cuenta? <a href="{{ route('register') }}">Regístrate</a></p>
                <a href="{{ url('/') }}">
                    <i class="fas fa-arrow-left" style="font-size:0.75rem;"></i>
                    Volver al inicio
                </a>
            </div>
        </div>

    </div>
</body>
</html>
