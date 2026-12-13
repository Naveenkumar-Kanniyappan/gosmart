<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name', 'Gosgmart') }}</title>
    <style>
        :root { color-scheme: light; font-family: Arial, sans-serif; color: #172033; background: #f4f7fb; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 24px; display: grid; place-items: center; }
        .error-card { width: min(100%, 560px); padding: clamp(28px, 7vw, 56px); border: 1px solid #e7ecf3; border-radius: 20px; background: #fff; box-shadow: 0 16px 48px rgba(20, 42, 75, .08); text-align: center; }
        .error-code { margin: 0 0 12px; color: #0d6efd; font-size: clamp(72px, 18vw, 132px); font-weight: 800; letter-spacing: -.08em; line-height: .95; }
        h1 { margin: 0 0 12px; font-size: clamp(23px, 5vw, 32px); }
        p { margin: 0; color: #5b6575; line-height: 1.6; }
        .error-actions { margin-top: 28px; display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; }
        .error-actions a { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; padding: 0 20px; border: 1px solid #0d6efd; border-radius: 999px; background: #0d6efd; color: #fff; font-weight: 700; text-decoration: none; }
        .error-actions a.secondary { background: #fff; color: #0d6efd; }
        .error-actions a:focus-visible { outline: 3px solid rgba(13, 110, 253, .3); outline-offset: 3px; }
    </style>
</head>
<body>
    <main class="error-card">
        <p class="error-code">@yield('code')</p>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <nav class="error-actions" aria-label="Error page links">
            <a href="{{ url('/') }}">Home</a>
            <a class="secondary" href="{{ url('/shop') }}">Shop</a>
        </nav>
    </main>
</body>
</html>
