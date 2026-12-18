<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light dark; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font: 1rem/1.6 system-ui, sans-serif; background: light-dark(#f3f6f9, #0d1520); color: light-dark(#0f1729, #f2f6fa); }
        main { box-sizing: border-box; width: min(26rem, calc(100vw - 2rem)); padding: 2rem; border: 1px solid light-dark(#d5dee8, #233243); border-radius: 1rem; background: light-dark(#fff, #15202d); }
        h1 { margin: 0 0 .5rem; font-size: 1.5rem; }
        .price { margin: 1rem 0; font-size: 2rem; font-weight: 700; }
        button { width: 100%; padding: .75rem 1rem; border: 0; border-radius: .5rem; background: #0f766e; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        a { color: light-dark(#0f766e, #2dd4bf); }
        dl { display: grid; grid-template-columns: auto 1fr; gap: .25rem 1rem; overflow-wrap: anywhere; }
        dt { opacity: .7; }
        dd { margin: 0; }
        .error { color: light-dark(#b91c1c, #fca5a5); }
    </style>
</head>
<body>
    <main>{{ $slot }}</main>
</body>
</html>
