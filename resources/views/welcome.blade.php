<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Kairos - Gestión de inventario para tu negocio de suplementos">
    <title>{{ config('app.name', 'Kairos') }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 50%, #0f0f0f 100%);
            color: #ffffff;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Efecto de partículas/estrellas en el fondo */
        body::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(2px 2px at 20% 30%, rgba(207, 166, 59, 0.3), transparent),
                radial-gradient(2px 2px at 60% 70%, rgba(207, 166, 59, 0.2), transparent),
                radial-gradient(1px 1px at 50% 50%, rgba(255, 215, 0, 0.2), transparent),
                radial-gradient(1px 1px at 80% 10%, rgba(207, 166, 59, 0.3), transparent);
            background-size: 200% 200%;
            animation: shimmer 15s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes shimmer {
            0%, 100% { background-position: 0% 0%; }
            50% { background-position: 100% 100%; }
        }

        .container {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 450px;
            width: 100%;
            animation: fadeIn 1s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            margin-bottom: 2rem;
        }

        .logo img {
            width: 180px;
            height: 180px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid rgba(207, 166, 59, 0.3);
            box-shadow: 
                0 8px 32px rgba(207, 166, 59, 0.2),
                0 0 60px rgba(207, 166, 59, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .logo img:hover {
            transform: scale(1.05);
            box-shadow: 
                0 12px 48px rgba(207, 166, 59, 0.3),
                0 0 80px rgba(207, 166, 59, 0.15);
        }

        .welcome-text {
            margin-bottom: 2.5rem;
        }

        .welcome-text h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #cfa63b 0%, #f4d87f 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .welcome-text p {
            color: #b0b0b0;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .button-group {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 14px 32px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .button::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .button:hover::before {
            width: 300px;
            height: 300px;
        }

        .button span {
            position: relative;
            z-index: 1;
        }

        .button-primary {
            background: linear-gradient(135deg, #cfa63b 0%, #e0bf6b 100%);
            color: #0a0a0a;
            box-shadow: 0 4px 15px rgba(207, 166, 59, 0.3);
        }

        .button-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(207, 166, 59, 0.4);
        }

        .button-primary:active {
            transform: translateY(0);
        }

        .button-secondary {
            background: transparent;
            color: #cfa63b;
            border-color: #cfa63b;
        }

        .button-secondary:hover {
            background: rgba(207, 166, 59, 0.1);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(207, 166, 59, 0.2);
        }

        .button-secondary:active {
            transform: translateY(0);
        }

        /* Responsive */
        @media (max-width: 480px) {
            .welcome-text h1 {
                font-size: 2rem;
            }

            .logo img {
                width: 150px;
                height: 150px;
            }

            .button {
                padding: 12px 24px;
                font-size: 0.95rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img src="{{ asset('img/logo-kairos-web.jpg') }}" alt="Logo de Kairos">
        </div>

        <div class="welcome-text">
            <h1>Bienvenido a Kairos</h1>
            <p>Gestiona tu inventario, impulsa tu negocio.</p>
        </div>

        <div class="button-group">
            <a href="{{ route('login') }}" class="button button-primary">
                <span>Iniciar Sesión</span>
            </a>
        </div>
    </div>
</body>
</html>