@props(['title'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    <link rel="icon" href="data:,">
    <style>
        :root {
            color-scheme: light dark;
            --counter: light-dark(#c9d6ea, #10182a);
            --paper: light-dark(#fff, #1d2740);
            --ink: light-dark(#16213c, #e8eefb);
            --soft: light-dark(#52607e, #a9b6d3);
            --line: light-dark(#b4c0d6, #43506e);
            --action: light-dark(#1f46c8, #9db6ff);
            --on-action: light-dark(#fff, #10182a);
            --good: light-dark(#11703a, #6fdc9a);
            --bad: light-dark(#b3261e, #ffa39b);
            --tear: 12px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; background: var(--counter); color: var(--ink); font: 1rem/1.5 ui-monospace, 'SF Mono', 'Cascadia Mono', Menlo, Consolas, monospace; }
        /* A till receipt: straight sides, torn at the top and bottom. */
        main {
            position: relative; width: min(25rem, 100%); display: grid; gap: 20px; padding: 40px 28px; background: var(--paper);
            --teeth: conic-gradient(from 135deg at 50% 0, #000 90deg, #0000 0) 50% 0 / calc(2 * var(--tear)) var(--tear) repeat-x;
            mask: var(--teeth), linear-gradient(#000 0 0) 0 var(--tear) / 100% calc(100% - 2 * var(--tear)) no-repeat,
                conic-gradient(from -45deg at 50% 100%, #000 90deg, #0000 0) 50% 100% / calc(2 * var(--tear)) var(--tear) repeat-x;
        }
        h1, p, dl, dd, ol { margin: 0; }
        h1 { font-size: 1.25rem; line-height: 1.3; }
        .shop { color: var(--soft); }
        .total { display: flex; justify-content: space-between; align-items: baseline; gap: 16px; padding: 14px 0; border-block: 2px dashed var(--line); }
        .total strong { font-size: 1.75rem; line-height: 1.2; font-variant-numeric: tabular-nums; }
        button { width: 100%; padding: 14px 16px; border: 0; border-radius: 4px; background: var(--action); color: var(--on-action); font: inherit; font-weight: 700; cursor: pointer; }
        button:hover { text-decoration: underline; text-underline-offset: 4px; }
        :focus-visible { outline: 3px solid var(--action); outline-offset: 3px; }
        a { color: var(--action); }
        dl { display: grid; gap: 10px; font-size: .875rem; overflow-wrap: anywhere; }
        dt { color: var(--soft); }
        ol { display: grid; gap: 8px; padding: 0; list-style: none; }
        li { display: flex; gap: 12px; color: var(--soft); }
        li::before { content: '[ ]'; }
        li.done { color: inherit; }
        li.done::before { content: '[x]'; color: var(--good); }
        .stamp { justify-self: end; padding: 4px 14px; border: 3px double; border-radius: 4px; color: var(--good); font-size: 1.5rem; font-weight: 700; text-transform: uppercase; rotate: -6deg; }
        .stamp.refunded { color: var(--soft); }
        .error { color: var(--bad); }
        .error:empty { display: none; }
        code { display: block; padding: 10px; border: 1px solid var(--line); font-size: .8125rem; overflow-wrap: anywhere; }
        small { color: var(--soft); }
    </style>
</head>
<body>
    <main>{{ $slot }}</main>
</body>
</html>
