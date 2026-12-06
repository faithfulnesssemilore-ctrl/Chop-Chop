<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Staff sign in') | Chop Chop Naija Admin</title>
    <link href="{{ asset('assets/css/all.min.css') }}" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --admin-page: #f4f6f7;
            --admin-surface: #fff;
            --admin-ink: #17211d;
            --admin-muted: #78827d;
            --admin-line: #e7ece9;
            --admin-accent: #d85d2a;
            --admin-green: #237b57;
            font-family: "DM Sans", sans-serif;
        }

        * { box-sizing: border-box; }
        body { display: grid; min-height: 100vh; grid-template-rows: auto 1fr auto; margin: 0; background: var(--admin-page); color: var(--admin-ink); }
        a { color: inherit; }
        :focus-visible { outline: 2px solid var(--admin-accent); outline-offset: 3px; }
        .admin-auth-header { display: flex; min-height: 72px; align-items: center; justify-content: space-between; gap: 20px; padding: 0 5vw; border-bottom: 1px solid var(--admin-line); background: var(--admin-surface); }
        .admin-auth-brand { display: flex; align-items: center; gap: 11px; color: var(--admin-ink); font-size: 13px; font-weight: 800; text-decoration: none; }
        .admin-auth-mark { display: grid; width: 36px; height: 36px; place-items: center; border-radius: 7px; background: var(--admin-accent); color: #fff; }
        .admin-auth-brand small { display: block; margin-top: 3px; color: var(--admin-muted); font-size: 9px; font-weight: 700; letter-spacing: 1px; }
        .admin-auth-storefront { color: var(--admin-muted); font-size: 12px; font-weight: 600; text-decoration: none; }
        .admin-auth-storefront:hover { color: var(--admin-ink); }
        .admin-auth-main { display: grid; place-items: center; padding: 40px 16px; }
        .admin-auth-card { width: min(100%, 420px); padding: 30px; border: 1px solid var(--admin-line); border-radius: 8px; background: var(--admin-surface); box-shadow: 0 12px 32px rgb(23 33 29 / 6%); }
        .admin-auth-eyebrow { margin: 0 0 8px; color: var(--admin-accent); font-size: 10px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; }
        .admin-auth-card h1 { margin: 0 0 8px; font-size: 24px; font-weight: 800; }
        .admin-auth-description { margin: 0 0 22px; color: var(--admin-muted); font-size: 13px; line-height: 1.6; }
        .admin-auth-label { display: block; margin: 0 0 6px; font-size: 12px; font-weight: 700; }
        .admin-auth-input { width: 100%; min-height: 42px; margin-bottom: 17px; padding: 9px 11px; border: 1px solid var(--admin-line); border-radius: 6px; background: #fff; color: var(--admin-ink); font: inherit; }
        .admin-auth-input:focus { border-color: var(--admin-green); outline: 2px solid rgb(35 123 87 / 18%); }
        .admin-auth-remember { display: flex; align-items: center; gap: 8px; margin: 0 0 20px; color: var(--admin-muted); font-size: 12px; }
        .admin-auth-submit { width: 100%; min-height: 42px; border: 0; border-radius: 6px; background: var(--admin-accent); color: #fff; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
        .admin-auth-submit:hover { background: #bd4d21; }
        .admin-auth-error { margin-bottom: 17px; padding: 11px 13px; border: 1px solid #f1c6c2; border-radius: 6px; background: #fff3f2; color: #9f2d25; font-size: 12px; }
        .admin-auth-error ul { margin: 0; padding-left: 18px; }
        .admin-auth-links { display: flex; justify-content: space-between; gap: 12px; margin-top: 18px; font-size: 12px; }
        .admin-auth-links a { color: var(--admin-green); font-weight: 700; text-decoration: none; }
        .admin-auth-links a:hover { text-decoration: underline; }
        .admin-auth-footer { padding: 16px; color: var(--admin-muted); font-size: 10px; text-align: center; }

        @media (max-width: 480px) {
            .admin-auth-header { min-height: 64px; padding: 0 16px; }
            .admin-auth-card { padding: 23px 20px; }
            .admin-auth-links { flex-direction: column; align-items: center; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>
    <header class="admin-auth-header">
        <a class="admin-auth-brand" href="{{ route('admin.login') }}">
            <span class="admin-auth-mark" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
            <span>CHOP CHOP<small>ADMIN WORKSPACE</small></span>
        </a>
        <a class="admin-auth-storefront" href="{{ route('home') }}">Return to storefront</a>
    </header>

    <main class="admin-auth-main">
        @yield('content')
    </main>

    <footer class="admin-auth-footer">Authorized staff only · Chop Chop Naija</footer>
</body>
</html>