<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar sesión — {{ config('app.name', 'Kairos') }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <div class="auth-container">

        <div class="auth-logo">
            <img src="{{ asset('img/logo-kairos-web.jpg') }}" alt="Logo Kairos">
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
                            class="password-input {{ $errors->has('password') ? 'is-invalid' : '' }}"
                            required autocomplete="current-password">
                        <button type="button" class="auth-password-toggle" id="toggle-password"
                            aria-label="Mostrar contraseña" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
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
                <p class="auth-muted">¿No tienes cuenta? Solicítala a un administrador.</p>
                <a href="{{ url('/') }}">
                    <i class="fas fa-arrow-left" style="font-size:0.75rem;"></i>
                    Volver al inicio
                </a>
            </div>
        </div>

    </div>
    <script>
        (function () {
            const btn = document.getElementById('toggle-password');
            const input = document.getElementById('password');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
                btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
                input.focus();
            });
        })();
    </script>
</body>
</html>
