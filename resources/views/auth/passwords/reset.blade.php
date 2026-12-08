<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Nueva contraseña — {{ config('app.name', 'Kairos') }}</title>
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
                <i class="fas fa-shield-alt"></i>
            </div>

            <p class="auth-card-title">Nueva contraseña</p>
            <p class="auth-card-subtitle">Elige una contraseña segura para tu cuenta.</p>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="auth-field">
                    <label for="email">Correo electrónico</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-envelope"></i>
                        <input id="email" type="email" name="email"
                            value="{{ $email ?? old('email') }}"
                            placeholder="correo@ejemplo.com"
                            class="{{ $errors->has('email') ? 'is-invalid' : '' }}"
                            required autofocus autocomplete="email">
                    </div>
                    @error('email')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="password">Nueva contraseña</label>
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
                    <i class="fas fa-check"></i>
                    <span>Restablecer contraseña</span>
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
