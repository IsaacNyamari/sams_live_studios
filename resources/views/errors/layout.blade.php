<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') · @yield('title') · Sam's Live Studios</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    {{-- Self-contained on purpose: error pages must render even when the build or database is down. --}}
    <style>
        :root { color-scheme: dark; }
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            background: radial-gradient(60rem 40rem at 80% -10%, rgba(207, 29, 24, .22), transparent 60%),
                        radial-gradient(50rem 30rem at -10% 110%, rgba(255, 184, 0, .10), transparent 60%),
                        #04060f;
            color: #e8ecf5;
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            display: flex;
            flex-direction: column;
        }
        header, footer { padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
        header a { display: inline-flex; align-items: center; gap: .6rem; color: inherit; text-decoration: none; }
        header img { height: 2.25rem; width: auto; }
        .brand { font-weight: 700; letter-spacing: .04em; text-transform: uppercase; font-size: .85rem; }
        .brand span { color: #f0241e; }
        main { flex: 1; display: grid; place-items: center; padding: 2rem 1.5rem; }
        .card { max-width: 40rem; width: 100%; text-align: center; }
        .code {
            font-size: clamp(5rem, 16vw, 9rem);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -.04em;
            background: linear-gradient(120deg, #f0241e 10%, #ffb800 90%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 0;
        }
        .eyebrow {
            margin: 1.25rem 0 .5rem;
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .22em;
            text-transform: uppercase;
            color: #ff6b66;
        }
        h1 { margin: 0 0 .75rem; font-size: clamp(1.5rem, 3.5vw, 2.1rem); font-weight: 700; }
        p.lead { margin: 0 auto 2rem; max-width: 34rem; color: #b5bdd0; line-height: 1.6; }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: .8rem 1.4rem; border-radius: .25rem;
            font-weight: 600; font-size: .95rem; text-decoration: none; cursor: pointer;
            border: 1px solid transparent; font-family: inherit;
        }
        .btn-primary { background: #cf1d18; color: #fff; }
        .btn-primary:hover { background: #f0241e; }
        .btn-ghost { background: transparent; color: #e8ecf5; border-color: rgba(255, 255, 255, .18); }
        .btn-ghost:hover { border-color: rgba(255, 255, 255, .4); }
        footer { font-size: .85rem; color: #8b93a8; flex-wrap: wrap; justify-content: center; text-align: center; }
        footer a { color: #b5bdd0; text-decoration: none; }
        footer a:hover { color: #fff; }
        .sep { margin: 0 .5rem; opacity: .5; }
    </style>
</head>
<body>
    <header>
        <a href="{{ url('/') }}" aria-label="Sam's Live Studios home">
            <img src="/images/site/logo-mark.png" alt="">
            <span class="brand">Sam's <span>Live</span> Studios</span>
        </a>
    </header>

    <main>
        <section class="card" aria-labelledby="error-title">
            <p class="code" aria-hidden="true">@yield('code')</p>
            <p class="eyebrow">@yield('eyebrow')</p>
            <h1 id="error-title">@yield('title')</h1>
            <p class="lead">@yield('message')</p>

            <div class="actions">
                <a class="btn btn-primary" href="{{ url('/') }}">{{ __('Back to home') }}</a>
                <a class="btn btn-ghost" href="{{ url('/contact') }}">{{ __('Contact us') }}</a>
            </div>
        </section>
    </main>

    <footer>
        <span>Utawala, Nairobi, Kenya</span>
        <span>
            <a href="tel:{{ str_replace(' ', '', config('site.contact.phones')[0] ?? '') }}">{{ config('site.contact.phones')[0] ?? '' }}</a>
            <span class="sep">·</span>
            <a href="mailto:{{ config('site.contact.inbox') }}">{{ config('site.contact.inbox') }}</a>
        </span>
    </footer>
</body>
</html>
