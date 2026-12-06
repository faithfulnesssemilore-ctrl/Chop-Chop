<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Dashboard | Chop Chop Naija</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/all.min.css') }}" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --page: #f4f6f7;
            --surface: #fff;
            --ink: #17211d;
            --muted: #78827d;
            --line: #e7ece9;
            --orange: #d85d2a;
            --orange-soft: #fff1e9;
            --green: #237b57;
            --green-soft: #eaf6ef;
            --blue: #4775a8;
            --blue-soft: #edf4fb;
            --gold: #a87818;
            --gold-soft: #fbf4e3;
            --sidebar-width: 248px;
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            background: var(--page);
            color: var(--ink);
            font-family: "DM Sans", sans-serif;
            font-size: 14px;
        }
        button, a { font: inherit; }
        a { color: inherit; text-decoration: none; }
        button { color: inherit; }
        :focus-visible { outline: 2px solid var(--orange); outline-offset: 3px; }

        .admin-shell { min-height: 100vh; }
        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 20;
            display: flex;
            width: var(--sidebar-width);
            flex-direction: column;
            border-right: 1px solid var(--line);
            background: var(--surface);
            transition: transform .2s ease;
        }
        .brand {
            display: flex;
            min-height: 76px;
            align-items: center;
            gap: 11px;
            padding: 0 22px;
            border-bottom: 1px solid var(--line);
            font-family: Manrope, sans-serif;
            font-size: 15px;
            font-weight: 800;
        }
        .brand-mark {
            display: grid;
            width: 36px;
            height: 36px;
            place-items: center;
            border-radius: 10px;
            background: var(--orange);
            color: #fff;
            font-size: 15px;
        }
        .brand span:last-child {
            display: block;
            margin-top: 2px;
            color: var(--muted);
            font-family: "DM Sans", sans-serif;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1.1px;
        }
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 22px 14px; }
        .nav-label {
            margin: 0 10px 9px;
            color: #929b96;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.15px;
            text-transform: uppercase;
        }
        .nav-group + .nav-group { margin-top: 27px; }
        .nav-link {
            display: flex;
            min-height: 40px;
            align-items: center;
            gap: 12px;
            margin: 3px 0;
            padding: 0 11px;
            border-radius: 6px;
            color: #5e6963;
            font-size: 13px;
            font-weight: 600;
            transition: background .16s ease, color .16s ease;
        }
        .nav-link i { width: 17px; color: #89938d; text-align: center; }
        .nav-link:hover { background: #f6f7f6; color: var(--ink); }
        .nav-link.active { background: var(--orange-soft); color: var(--orange); }
        .nav-link.active i { color: var(--orange); }
        .sidebar-bottom { padding: 14px; border-top: 1px solid var(--line); }
        .store-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 10px;
            border-radius: 6px;
            color: #5e6963;
            font-weight: 600;
        }
        .store-link:hover { background: #f6f7f6; color: var(--ink); }

        .main { min-height: 100vh; margin-left: var(--sidebar-width); }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            min-height: 76px;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 0 32px;
            border-bottom: 1px solid var(--line);
            background: rgb(255 255 255 / 94%);
            backdrop-filter: blur(12px);
        }
        .topbar-left, .topbar-actions, .admin-identity { display: flex; align-items: center; }
        .topbar-left { gap: 12px; }
        .crumb { color: var(--muted); font-size: 12px; }
        .crumb strong { color: var(--ink); font-weight: 700; }
        .menu-toggle {
            display: none;
            width: 36px;
            height: 36px;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: var(--surface);
            cursor: pointer;
        }
        .topbar-actions { gap: 16px; }
        .today { color: var(--muted); font-size: 12px; }
        .admin-logout { min-height: 36px; padding: 0 11px; border: 1px solid var(--line); border-radius: 6px; background: var(--surface); color: #536059; font-size: 12px; font-weight: 700; }
        .admin-identity { gap: 10px; padding-left: 16px; border-left: 1px solid var(--line); }
        .avatar {
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            border-radius: 50%;
            background: #e8eee9;
            color: var(--green);
            font-size: 12px;
            font-weight: 700;
        }
        .identity-name { font-size: 12px; font-weight: 700; }
        .identity-role { margin-top: 2px; color: var(--muted); font-size: 10px; }

        .content { width: min(100%, 1500px); margin: 0 auto; padding: 30px 32px 42px; }
        .page-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 23px;
        }
        .eyebrow { margin: 0 0 7px; color: var(--orange); font-size: 10px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; }
        h1, h2, p { margin-top: 0; }
        h1, h2 { font-family: Manrope, sans-serif; }
        h1 { margin-bottom: 5px; font-size: 25px; letter-spacing: 0; line-height: 1.25; }
        .page-subtitle { margin: 0; color: var(--muted); font-size: 13px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .stat-card, .panel {
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--surface);
            box-shadow: 0 1px 2px rgb(25 37 30 / 3%);
        }
        .stat-card { min-height: 133px; padding: 17px 18px; }
        .stat-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .stat-label { color: var(--muted); font-size: 12px; font-weight: 600; }
        .stat-icon {
            display: grid;
            width: 32px;
            height: 32px;
            place-items: center;
            border-radius: 7px;
            font-size: 13px;
        }
        .stat-icon.orange { background: var(--orange-soft); color: var(--orange); }
        .stat-icon.green { background: var(--green-soft); color: var(--green); }
        .stat-icon.blue { background: var(--blue-soft); color: var(--blue); }
        .stat-icon.gold { background: var(--gold-soft); color: var(--gold); }
        .stat-value { margin: 15px 0 4px; font-family: Manrope, sans-serif; font-size: 25px; font-weight: 800; line-height: 1; }
        .stat-note { margin: 0; color: #929b96; font-size: 11px; }

        .dashboard-grid { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(280px, 1fr); gap: 16px; margin-top: 17px; }
        .panel { min-width: 0; }
        .panel-header { display: flex; min-height: 62px; align-items: center; justify-content: space-between; gap: 12px; padding: 0 18px; border-bottom: 1px solid var(--line); }
        .panel-header h2 { margin: 0; font-size: 14px; font-weight: 800; }
        .panel-subtitle { margin: 4px 0 0; color: var(--muted); font-size: 11px; }
        .panel-body { padding: 18px; }
        .chart-legend { display: flex; align-items: center; gap: 7px; color: var(--muted); font-size: 11px; }
        .legend-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--orange); }
        .chart-empty {
            display: grid;
            min-height: 228px;
            place-items: center;
            border: 1px dashed #dfe6e2;
            border-radius: 6px;
            background: linear-gradient(180deg, #fcfdfc, #fff);
            color: #8a948e;
            text-align: center;
        }
        .chart-empty i { margin-bottom: 10px; color: #b6c0ba; font-size: 21px; }
        .chart-empty p { margin: 0; font-size: 12px; }
        .status-list { display: grid; gap: 17px; }
        .status-row { display: grid; grid-template-columns: 90px 1fr 30px; align-items: center; gap: 10px; }
        .status-name, .status-count { font-size: 11px; font-weight: 600; }
        .status-name { color: #657069; }
        .status-count { color: var(--muted); text-align: right; }
        .status-track { height: 7px; overflow: hidden; border-radius: 99px; background: #eef1ef; }
        .status-fill { width: 0; height: 100%; border-radius: inherit; background: var(--green); }
        .status-fill.orange { background: var(--orange); }
        .status-fill.blue { background: var(--blue); }
        .status-fill.gold { background: #d1a342; }
        .status-fill.gray { background: #aab4ae; }
        .table-panel { margin-top: 17px; }
        .panel-action { color: var(--orange); font-size: 11px; font-weight: 700; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; white-space: nowrap; }
        th, td { padding: 12px 17px; border-bottom: 1px solid #eef1ef; }
        th { background: #fafbfa; color: #858f89; font-size: 10px; font-weight: 700; letter-spacing: .45px; text-transform: uppercase; }
        td { color: #4a554f; font-size: 12px; }
        tbody tr:last-child td { border-bottom: 0; }
        .empty-row { padding: 34px 16px; color: var(--muted); text-align: center; }
        .empty-row i { display: block; margin-bottom: 10px; color: #b6c0ba; font-size: 18px; }
        .mobile-backdrop { display: none; }
        .footer-note { padding-top: 20px; color: #98a19b; font-size: 10px; text-align: right; }

        @media (max-width: 1100px) {
            .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .dashboard-grid { grid-template-columns: minmax(0, 1.3fr) minmax(250px, 1fr); }
            .content { padding-right: 22px; padding-left: 22px; }
            .topbar { padding-right: 22px; padding-left: 22px; }
        }
        @media (max-width: 760px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.is-open { transform: translateX(0); }
            .mobile-backdrop.is-visible { position: fixed; inset: 0; z-index: 19; display: block; background: rgb(17 28 22 / 42%); }
            .main { margin-left: 0; }
            .menu-toggle { display: inline-flex; }
            .topbar { min-height: 64px; padding: 0 16px; }
            .topbar-actions { gap: 9px; }
            .today, .identity-copy { display: none; }
            .admin-identity { padding-left: 10px; }
            .content { padding: 23px 16px 32px; }
            .dashboard-grid { grid-template-columns: 1fr; }
            .page-heading { align-items: flex-start; }
            h1 { font-size: 22px; }
        }
        @media (max-width: 430px) {
            .stats-grid { gap: 9px; }
            .stat-card { min-height: 122px; padding: 13px; }
            .stat-value { font-size: 22px; }
            .panel-header, .panel-body { padding-right: 13px; padding-left: 13px; }
            th, td { padding-right: 12px; padding-left: 12px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>
    <div class="admin-shell">
        <aside class="sidebar" id="admin-sidebar" aria-label="Admin navigation">
            <a class="brand" href="{{ route('admin.dashboard') }}">
                <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-utensils"></i></span>
                <span>CHOP CHOP<span>ADMIN WORKSPACE</span></span>
            </a>

            <nav class="sidebar-nav">
                <div class="nav-group">
                    <p class="nav-label">Workspace</p>
                    <a class="nav-link active" href="{{ route('admin.dashboard') }}" aria-current="page"><i class="fa-solid fa-chart-pie"></i><span>Overview</span></a>
                    @can('manage_orders')
                        <a class="nav-link" href="{{ route('admin.orders.index') }}"><i class="fa-solid fa-receipt"></i><span>Orders</span></a>
                    @endcan
                    @can('manage_inventory')
                        <a class="nav-link" href="{{ route('admin.inventory.index') }}"><i class="fa-solid fa-boxes-stacked"></i><span>Inventory</span></a>
                    @endcan
                    @can('manage_products')
                        <a class="nav-link" href="{{ route('admin.products.index') }}"><i class="fa-solid fa-box"></i><span>Products</span></a>
                    @endcan
                </div>
                <div class="nav-group">
                    <p class="nav-label">Store</p>
                    <a class="nav-link" href="#sales"><i class="fa-solid fa-chart-line"></i><span>Sales</span></a>
                    <a class="nav-link" href="#order-status"><i class="fa-solid fa-layer-group"></i><span>Order status</span></a>
                </div>
            </nav>

            <div class="sidebar-bottom">
                <a class="store-link" href="{{ route('home') }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>View storefront</span></a>
            </div>
        </aside>
        <div class="mobile-backdrop" id="admin-backdrop" aria-hidden="true"></div>

        <div class="main">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-toggle" id="admin-menu-toggle" type="button" aria-label="Open admin navigation" aria-controls="admin-sidebar" aria-expanded="false">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <div class="crumb">Admin <span aria-hidden="true">/</span> <strong>Overview</strong></div>
                </div>
                <div class="topbar-actions">
                    <span class="today">{{ now()->format('l, F j, Y') }}</span>
                    <div class="admin-identity">
                        <span class="avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}</span>
                        <div class="identity-copy">
                            <div class="identity-name">{{ auth()->user()?->name ?? 'Administrator' }}</div>
                            <div class="identity-role">{{ auth()->user()?->getRoleNames()->first() ?? 'Admin workspace' }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="admin-logout" type="submit">Sign out</button></form>
                </div>
            </header>

            <main class="content" id="overview">
                <section class="page-heading">
                    <div>
                        <p class="eyebrow">Store management</p>
                        <h1>Overview</h1>
                        <p class="page-subtitle">A clear view of your store's activity.</p>
                    </div>
                </section>

                <section class="stats-grid" aria-label="Store metrics">
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Paid sales today</span><span class="stat-icon orange"><i class="fa-solid fa-naira-sign" aria-hidden="true"></i></span></div>
                        <p class="stat-value">{{ isset($todayPaidSales) ? '₦'.number_format((float) $todayPaidSales, 2) : '—' }}</p>
                        <p class="stat-note">Verified payments received today</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Orders today</span><span class="stat-icon green"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span></div>
                        <p class="stat-value">{{ isset($ordersToday) ? number_format((int) $ordersToday) : '—' }}</p>
                        <p class="stat-note">Orders placed since midnight</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Orders to process</span><span class="stat-icon blue"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span></div>
                        <p class="stat-value">{{ isset($ordersToProcess) ? number_format((int) $ordersToProcess) : '—' }}</p>
                        <p class="stat-note">Paid orders awaiting preparation</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Low-stock variants</span><span class="stat-icon gold"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span></div>
                        <p class="stat-value">{{ isset($lowStockCount) ? number_format((int) $lowStockCount) : '—' }}</p>
                        <p class="stat-note">At or below their stock threshold</p>
                    </article>
                </section>

                <section class="dashboard-grid" aria-label="Sales and order summary">
                    <article class="panel" id="sales">
                        <div class="panel-header">
                            <div><h2>Sales overview</h2><p class="panel-subtitle">Verified paid sales by month</p></div>
                            <span class="chart-legend"><span class="legend-dot"></span>Paid sales</span>
                        </div>
                        <div class="panel-body">
                            @if (!empty($salesSeries))
                                @php($maxSales = max(array_map(fn ($item) => (float) ($item['amount'] ?? 0), $salesSeries)) ?: 1)
                                <div class="status-list" aria-label="Monthly sales chart">
                                    @foreach ($salesSeries as $month)
                                        @php($barWidth = min(100, max(0, ((float) ($month['amount'] ?? 0) / $maxSales) * 100)))
                                        <div class="status-row">
                                            <span class="status-name">{{ $month['label'] ?? '' }}</span>
                                            <span class="status-track"><span class="status-fill orange" style="display:block;width:{{ $barWidth }}%"></span></span>
                                            <span class="status-count">₦{{ number_format((float) ($month['amount'] ?? 0)) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="chart-empty"><div><i class="fa-solid fa-chart-area" aria-hidden="true"></i><p>Sales data will appear here.</p></div></div>
                            @endif
                        </div>
                    </article>

                    <article class="panel" id="order-status">
                        <div class="panel-header"><div><h2>Order status</h2><p class="panel-subtitle">Current order breakdown</p></div></div>
                        <div class="panel-body">
                            @if (!empty($orderStatuses))
                                <div class="status-list">
                                    @foreach ($orderStatuses as $status)
                                        <div class="status-row">
                                            <span class="status-name">{{ $status['label'] ?? 'Other' }}</span>
                                            <span class="status-track"><span class="status-fill {{ $status['tone'] ?? '' }}" style="display:block;width:{{ min(100, max(0, (float) ($status['percentage'] ?? 0))) }}%"></span></span>
                                            <span class="status-count">{{ number_format((int) ($status['count'] ?? 0)) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="chart-empty"><div><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i><p>Order activity will appear here.</p></div></div>
                            @endif
                        </div>
                    </article>
                </section>

                @can('manage_orders')
                <section class="panel table-panel" id="orders">
                    <div class="panel-header">
                        <div><h2>Recent orders</h2><p class="panel-subtitle">Latest activity from your store</p></div>
                        <a class="panel-action" href="{{ route('admin.orders.index') }}">View all orders</a>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th>Total</th></tr></thead>
                            <tbody>
                                @forelse ($recentOrders ?? [] as $order)
                                    <tr>
                                        <td>{{ $order['number'] ?? '—' }}</td>
                                        <td>{{ $order['customer'] ?? '—' }}</td>
                                        <td>{{ $order['date'] ?? '—' }}</td>
                                        <td>{{ ucfirst($order['status'] ?? 'pending') }}</td>
                                        <td>₦{{ number_format((float) ($order['total'] ?? 0), 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="empty-row" colspan="5"><i class="fa-solid fa-receipt" aria-hidden="true"></i>No recent orders to show.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
                @endcan

                @can('manage_inventory')
                <section class="panel table-panel" id="low-stock">
                    <div class="panel-header">
                        <div><h2>Low-stock variants</h2><p class="panel-subtitle">Active variants at or below their threshold</p></div>
                        @can('manage_inventory')
                            <a class="panel-action" href="{{ route('admin.inventory.index') }}">Open inventory</a>
                        @endcan
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Product / variant</th><th>SKU</th><th>Available</th><th>Threshold</th></tr></thead>
                            <tbody>
                                @forelse ($lowStockVariants ?? [] as $inventory)
                                    <tr>
                                        <td>{{ $inventory->variant->product->name }}<div class="text-secondary small">{{ $inventory->variant->title }}</div></td>
                                        <td>{{ $inventory->variant->sku }}</td>
                                        <td>{{ number_format($inventory->available_quantity) }}</td>
                                        <td>{{ number_format($inventory->low_stock_threshold) }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="empty-row" colspan="4"><i class="fa-solid fa-box-open" aria-hidden="true"></i>No low-stock active variants.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
                @endcan

                <div class="footer-note">Chop Chop Naija · Admin workspace · <a href="https://datadropx.net" target="_blank" rel="noopener noreferrer">Designed &amp; developed by DataDropX</a></div>
            </main>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('admin-backdrop');
        const toggle = document.getElementById('admin-menu-toggle');

        function setSidebarOpen(isOpen) {
            sidebar.classList.toggle('is-open', isOpen);
            backdrop.classList.toggle('is-visible', isOpen);
            toggle.setAttribute('aria-expanded', String(isOpen));
        }

        toggle.addEventListener('click', () => {
            setSidebarOpen(!sidebar.classList.contains('is-open'));
        });
        backdrop.addEventListener('click', () => setSidebarOpen(false));
        sidebar.querySelectorAll('a[href^="#"]').forEach((link) => {
            link.addEventListener('click', () => setSidebarOpen(false));
        });
    </script>
</body>
</html>