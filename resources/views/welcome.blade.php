<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kairos</title>
    <style>
        body {
            margin: 0;
            height: 100vh;
            background: linear-gradient(to bottom, #000000, #0a0a0a, #121212); /* Negro difuminado */
            color: white;
            font-family: Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .center-content {
            text-align: center;
        }

        .logo img {
            width: 180px;
            height: 180px;
            object-fit: cover;
            border-radius: 50%;
            box-shadow: 0 0 15px rgba(255, 215, 0, 0.4);
            margin-bottom: 30px;
        }

        .button {
            display: block;
            width: 200px;
            margin: 10px auto;
            background-color: #cfa63b; /* Dorado suave */
            color: black;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s, transform 0.3s;
        }

        .button:hover {
            background-color: #e0bf6b;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="center-content">
        <div class="logo">
            <img src="{{ asset('img/kairosimg.jpeg') }}" alt="Logo Kairos">
        </div>

        <a href="{{ route('login') }}" class="button">Iniciar Sesión</a>
        <a href="{{ route('register') }}" class="button">Registrar</a>
    </div>
</body>
</html>
