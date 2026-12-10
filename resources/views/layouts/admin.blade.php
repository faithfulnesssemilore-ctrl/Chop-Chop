<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') | Chop Chop Naija</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/all.min.css') }}" rel="stylesheet">
    <style>
        :root { color-scheme: light; --admin-page:#f4f6f7; --admin-surface:#fff; --admin-ink:#17211d; --admin-muted:#78827d; --admin-line:#e7ece9; --admin-accent:#d85d2a; --admin-soft:#fff1e9; --admin-green:#237b57; --admin-green-soft:#eaf6ef; --admin-sidebar:248px; }
        * { box-sizing:border-box; }
        body { margin:0; background:var(--admin-page); color:var(--admin-ink); font:14px "DM Sans",sans-serif; }
        a { color:inherit; text-decoration:none; }
        :focus-visible { outline:2px solid var(--admin-accent); outline-offset:3px; }
        .admin-sidebar { position:fixed; inset:0 auto 0 0; z-index:20; display:flex; width:var(--admin-sidebar); flex-direction:column; border-right:1px solid var(--admin-line); background:var(--admin-surface); transition:transform .2s ease; }
        .admin-brand { display:flex; min-height:76px; align-items:center; gap:11px; padding:0 22px; border-bottom:1px solid var(--admin-line); font:800 15px Manrope,sans-serif; }
        .admin-brand-mark { display:grid; width:36px; height:36px; place-items:center; border-radius:8px; background:var(--admin-accent); color:#fff; }
        .admin-brand small { display:block; margin-top:2px; color:var(--admin-muted); font:600 10px "DM Sans",sans-serif; letter-spacing:1px; }
        .admin-nav { flex:1; overflow-y:auto; padding:22px 14px; }
        .admin-nav-label { margin:0 10px 9px; color:#929b96; font-size:10px; font-weight:700; letter-spacing:1px; text-transform:uppercase; }
        .admin-nav-link { display:flex; min-height:40px; align-items:center; gap:12px; margin:3px 0; padding:0 11px; border-radius:6px; color:#5e6963; font-size:13px; font-weight:600; }
        .admin-nav-link i { width:17px; color:#89938d; text-align:center; }
        .admin-nav-link:hover { background:#f6f7f6; color:var(--admin-ink); }
        .admin-nav-link.active { background:var(--admin-soft); color:var(--admin-accent); }
        .admin-nav-link.active i { color:var(--admin-accent); }
        .admin-sidebar-bottom { padding:14px; border-top:1px solid var(--admin-line); }
        .admin-store-link { display:block; padding:11px 10px; border-radius:6px; color:#5e6963; font-weight:600; }
        .admin-store-link:hover { background:#f6f7f6; }
        .admin-main { min-height:100vh; margin-left:var(--admin-sidebar); }
        .admin-topbar { position:sticky; top:0; z-index:10; display:flex; min-height:76px; align-items:center; justify-content:space-between; gap:18px; padding:0 32px; border-bottom:1px solid var(--admin-line); background:rgb(255 255 255 / 94%); backdrop-filter:blur(12px); }
        .admin-crumb { color:var(--admin-muted); font-size:12px; }
        .admin-topbar-right,.admin-identity { display:flex; align-items:center; }
        .admin-topbar-right { gap:16px; }
        .admin-identity { gap:10px; padding-left:16px; border-left:1px solid var(--admin-line); }
        .admin-avatar { display:grid; width:34px; height:34px; place-items:center; border-radius:50%; background:var(--admin-green-soft); color:var(--admin-green); font-weight:700; }
        .admin-user-name { font-size:12px; font-weight:700; }
        .admin-user-role { margin-top:2px; color:var(--admin-muted); font-size:10px; text-transform:capitalize; }
        .admin-logout { padding:7px 10px; border:1px solid var(--admin-line); border-radius:6px; background:#fff; color:#536059; font-size:12px; font-weight:700; }
        .admin-content { width:min(100%,1500px); margin:0 auto; padding:30px 32px 42px; }
        .admin-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:22px; }
        .admin-eyebrow { margin:0 0 7px; color:var(--admin-accent); font-size:10px; font-weight:700; letter-spacing:1px; text-transform:uppercase; }
        .admin-heading h1 { margin:0 0 5px; font:800 25px/1.25 Manrope,sans-serif; }
        .admin-subtitle { margin:0; color:var(--admin-muted); font-size:13px; }
        .admin-panel { overflow:hidden; border:1px solid var(--admin-line); border-radius:8px; background:#fff; box-shadow:0 1px 2px rgb(25 37 30 / 3%); }
        .admin-panel-header { display:flex; min-height:62px; align-items:center; justify-content:space-between; gap:12px; padding:12px 18px; border-bottom:1px solid var(--admin-line); }
        .admin-panel-header h2 { margin:0; font:800 14px Manrope,sans-serif; }
        .admin-panel-body { padding:18px; }
        .admin-table-wrap { overflow-x:auto; }
        .admin-table { width:100%; margin:0; border-collapse:collapse; white-space:nowrap; }
        .admin-product-thumb { width:42px; height:42px; object-fit:cover; border:1px solid var(--admin-line); border-radius:6px; }
        .admin-table th,.admin-table td { padding:12px 17px; border-bottom:1px solid #eef1ef; text-align:left; vertical-align:middle; }
        .admin-table th { background:#fafbfa; color:#858f89; font-size:10px; letter-spacing:.45px; text-transform:uppercase; }
        .admin-table td { color:#4a554f; font-size:12px; }
        .admin-table tr:last-child td { border-bottom:0; }
        .admin-search { display:flex; gap:8px; }
        .admin-search input,.admin-search select { min-height:38px; border:1px solid var(--admin-line); border-radius:6px; padding:0 11px; }
        .admin-button { display:inline-flex; min-height:38px; align-items:center; justify-content:center; gap:8px; padding:0 13px; border:1px solid var(--admin-accent); border-radius:6px; background:var(--admin-accent); color:#fff; font-size:12px; font-weight:700; }
        .admin-button:hover { background:#bd4d21; color:#fff; }
        .admin-button.secondary { border-color:var(--admin-line); background:#fff; color:#48534d; }
        .admin-button.secondary:hover { background:#f6f7f6; color:var(--admin-ink); }
        .admin-status { display:inline-flex; padding:4px 8px; border-radius:999px; background:var(--admin-green-soft); color:var(--admin-green); font-size:10px; font-weight:700; }
        .admin-status.draft { background:#f1f3f2; color:#657069; }
        .admin-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
        .admin-field { display:grid; gap:6px; }
        .admin-field.full { grid-column:1/-1; }
        .admin-field label { color:#536059; font-size:12px; font-weight:700; }
        .admin-field input,.admin-field select,.admin-field textarea { width:100%; min-height:40px; border:1px solid var(--admin-line); border-radius:6px; padding:9px 11px; background:#fff; }
        .admin-field textarea { min-height:120px; resize:vertical; }
        .admin-field-error { color:#b42318; font-size:11px; }
        .admin-form-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:20px; }
        .admin-alert { margin-bottom:16px; padding:12px 14px; border:1px solid #c9e6d3; border-radius:6px; background:#effaf2; color:#236342; }
        .admin-footer { padding-top:20px; color:#98a19b; font-size:10px; text-align:right; }
        .admin-footer a { color:inherit; text-decoration:underline; }
        .admin-mobile-toggle,.admin-backdrop { display:none; }
        @media(max-width:900px) { .admin-content { padding-right:22px; padding-left:22px; } .admin-topbar { padding-right:22px; padding-left:22px; } }
        @media(max-width:760px) { .admin-sidebar { transform:translateX(-100%); } .admin-sidebar.is-open { transform:translateX(0); } .admin-backdrop.is-visible { position:fixed; inset:0; z-index:19; display:block; background:rgb(17 28 22 / 42%); } .admin-main { margin-left:0; } .admin-mobile-toggle { display:inline-flex; width:36px; height:36px; align-items:center; justify-content:center; border:1px solid var(--admin-line); border-radius:6px; background:#fff; } .admin-topbar { min-height:64px; padding:0 16px; } .admin-topbar-left { display:flex; align-items:center; gap:10px; } .admin-topbar-right { gap:8px; } .admin-identity-copy { display:none; } .admin-identity { padding-left:8px; } .admin-content { padding:23px 16px 32px; } .admin-heading { align-items:flex-start; } .admin-heading h1 { font-size:22px; } .admin-form-grid { grid-template-columns:1fr; } .admin-field.full { grid-column:auto; } }
        @media(prefers-reduced-motion:reduce) { *,*::before,*::after { scroll-behavior:auto!important; transition-duration:.01ms!important; } }
    </style>
    @stack('styles')
</head>
<body>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <span class="admin-brand-mark" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
            <span>CHOP CHOP<small>ADMIN WORKSPACE</small></span>
        </a>
        <nav class="admin-nav">
            <p class="admin-nav-label">Workspace</p>
            <a class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-pie"></i><span>Overview</span></a>
            @can('manage_orders')
                <a class="admin-nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}"><i class="fa-solid fa-receipt"></i><span>Orders</span></a>
            @endcan
            @can('manage_reservations')
                <a class="admin-nav-link {{ request()->routeIs('admin.reservations.*') ? 'active' : '' }}" href="{{ route('admin.reservations.index') }}"><i class="fa-solid fa-calendar-check"></i><span>Reservations</span></a>
            @endcan
            @can('manage_inventory')
                <a class="admin-nav-link {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}" href="{{ route('admin.inventory.index') }}"><i class="fa-solid fa-boxes-stacked"></i><span>Inventory</span></a>
            @endcan
            @can('manage_products')
                <a class="admin-nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}"><i class="fa-solid fa-box"></i><span>Products</span></a>
            @endcan
            @can('manage_store_settings')
                <a class="admin-nav-link {{ request()->routeIs('admin.promotions.*') ? 'active' : '' }}" href="{{ route('admin.promotions.index') }}"><i class="fa-solid fa-tags"></i><span>Promotions</span></a>
                <a class="admin-nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}"><i class="fa-solid fa-bullhorn"></i><span>Notifications</span></a>
            @endcan
            @can('manage_roles')
                <a class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="fa-solid fa-users-gear"></i><span>Accounts</span></a>
            @endcan
            @can('view_audit_logs')
                <a class="admin-nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}"><i class="fa-solid fa-shield-halved"></i><span>Audit logs</span></a>
                <a class="admin-nav-link {{ request()->routeIs('admin.security-events.*') ? 'active' : '' }}" href="{{ route('admin.security-events.index') }}"><i class="fa-solid fa-triangle-exclamation"></i><span>Security events</span></a>
            @endcan
        </nav>
        <div class="admin-sidebar-bottom">
            <a class="admin-store-link" href="{{ route('home') }}"><i class="fa-solid fa-arrow-up-right-from-square"></i> &nbsp;View storefront</a>
        </div>
    </aside>
    <div class="admin-backdrop" id="admin-backdrop" aria-hidden="true"></div>
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-left">
                <button class="admin-mobile-toggle" id="admin-menu-toggle" type="button" aria-label="Open admin navigation" aria-controls="admin-sidebar" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
                <div class="admin-crumb">Admin <span aria-hidden="true">/</span> <strong>@yield('breadcrumb', 'Overview')</strong></div>
            </div>
            <div class="admin-topbar-right">
                <div class="admin-identity">
                    <span class="admin-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <div class="admin-identity-copy"><div class="admin-user-name">{{ auth()->user()->name }}</div><div class="admin-user-role">{{ auth()->user()->getRoleNames()->first() }}</div></div>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="admin-logout" type="submit">Sign out</button></form>
            </div>
        </header>
        <main class="admin-content">
            @if (session('status'))<div class="admin-alert" role="status">{{ session('status') }}</div>@endif
            @yield('content')
            <footer class="admin-footer">Chop Chop Naija · <a href="https://datadropx.net" target="_blank" rel="noopener noreferrer">Designed &amp; developed by DataDropX</a></footer>
        </main>
    </div>
    <script>
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('admin-backdrop');
        const toggle = document.getElementById('admin-menu-toggle');
        function setAdminSidebarOpen(isOpen) {
            sidebar.classList.toggle('is-open', isOpen);
            backdrop.classList.toggle('is-visible', isOpen);
            toggle.setAttribute('aria-expanded', String(isOpen));
        }
        toggle.addEventListener('click', () => setAdminSidebarOpen(!sidebar.classList.contains('is-open')));
        backdrop.addEventListener('click', () => setAdminSidebarOpen(false));
    </script>
</body>
</html>