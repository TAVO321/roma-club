<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — ROM'A CLUB</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #fafaf9;
            color: #44403c;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 1.5rem;
            text-align: center;
        }
        .container { max-width: 480px; }
        .code {
            font-size: 6rem;
            font-weight: 900;
            line-height: 1;
            color: #a8a29e;
            margin-bottom: 1rem;
        }
        h1 { font-size: 1.5rem; margin: 0 0 1rem; }
        p { margin: 0 0 1.5rem; line-height: 1.6; }
        a {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: #44403c;
            color: #fff;
            text-decoration: none;
            border-radius: 9999px;
            font-weight: 600;
        }
        a:hover { background: #292524; }
    </style>
</head>
<body>
    <div class="container">
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Volver al inicio</a>
    </div>
</body>
</html>
