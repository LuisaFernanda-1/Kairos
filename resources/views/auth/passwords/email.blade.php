<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Recuperar contraseña — {{ config('app.name', 'Kairos') }}</title>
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
                <i class="fas fa-key"></i>
            </div>

            <p class="auth-card-title">¿Olvidaste tu contraseña?</p>
            <p class="auth-card-subtitle">
                Ingresa tu correo y te enviaremos un enlace para restablecerla.
            </p>

            @if (session('status'))
                <div class="auth-alert">
                    <i class="fas fa-check-circle"></i>
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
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

                <button type="submit" class="auth-btn">
                    <i class="fas fa-paper-plane"></i>
                    <span>Enviar enlace de recuperación</span>
                </button>
            </form>

            <hr class="auth-divider">

            <div class="auth-footer">
                <a href="{{ route('login') }}">
                    <i class="fas fa-arrow-left" style="font-size:0.75rem;"></i>
                    Volver a iniciar sesión
                </a>
            </div>

        </div>
    </div>
</body>
</html>
