<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFF8EA">
    <title>@yield('title', 'Terjadi kendala') | {{ config('app.name', 'Dagangin') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 24px; background: #FFF8EA; color: #243128; font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        main { width: min(100%, 34rem); padding: clamp(24px, 6vw, 48px); border: 1px solid #e4e4db; border-radius: 14px; background: #FFFCF5; text-align: center; }
        .brand { display: inline-flex; min-height: 44px; align-items: center; gap: 10px; color: #245B45; font-size: 18px; font-weight: 800; text-decoration: none; }
        .mark { display: grid; width: 40px; height: 40px; place-items: center; border-radius: 12px; background: #245B45; color: white; }
        .code { margin: 32px 0 8px; color: #245B45; font-size: clamp(56px, 16vw, 88px); font-weight: 800; line-height: 1; }
        h1 { margin: 0; font-size: clamp(22px, 5vw, 30px); line-height: 1.2; }
        p { margin: 12px 0 24px; color: #526359; line-height: 1.6; }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
        .actions a, .actions button { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; border: 1px solid #d5d4ca; border-radius: 8px; padding: 0 16px; background: transparent; color: #243128; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .actions a:first-child { border-color: #245B45; background: #245B45; color: #fff; }
        a:focus-visible { outline: 3px solid #bd704b; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <a href="{{ route('products.index') }}" class="brand"><span class="mark" aria-hidden="true">D</span><span>Dagangin</span></a>
        <p class="code">@yield('code')</p>
        <h1>@yield('title', 'Terjadi kendala')</h1>
        <p>@yield('message')</p>
        <div class="actions"><a href="{{ route('products.index') }}">Kembali ke katalog</a><button type="button" onclick="history.back()">Kembali ke halaman sebelumnya</button></div>
    </main>
</body>
</html>
