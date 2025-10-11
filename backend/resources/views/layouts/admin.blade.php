<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Shopee Dashboard')</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}" />
    <style>
        :root {
            color-scheme: light;
            font-family: "Inter", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        body {
            margin: 0;
            background: #f5f6fa;
            color: #1f2937;
        }
        .layout {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 260px;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            padding: 16px 0;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 24px 16px 24px;
            border-bottom: 1px solid #f0f2f5;
            margin-bottom: 12px;
        }
        .brand-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: #f97316;
            display: grid;
            place-items: center;
            color: #fff;
            font-weight: 700;
        }
        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }
        .brand-text strong {
            font-size: 16px;
        }
        .brand-text span {
            font-size: 12px;
            color: #9ca3af;
        }
        nav {
            flex: 1;
            overflow-y: auto;
            padding: 0 12px 24px 12px;
        }
        .nav-section {
            margin-bottom: 18px;
        }
        .nav-title {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: #9ca3af;
            margin: 12px 12px 8px;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            color: #374151;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.2s ease, color 0.2s ease;
        }
        .nav-link:hover {
            background: #f3f4f6;
            color: #111827;
        }
        .nav-link.active {
            background: #eef2ff;
            color: #4338ca;
            font-weight: 600;
        }
        .nav-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .nav-icon {
            width: 18px;
            height: 18px;
            border-radius: 6px;
            background: #e5e7eb;
        }
        .content-shell {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            height: 64px;
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            gap: 20px;
        }
        .topbar-heading {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .topbar-heading h1 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: #111827;
        }
        .topbar-meta {
            font-size: 13px;
            color: #6b7280;
        }
        .topbar-controls {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .topbar-shop-form {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }
        .topbar-shop-select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #fff;
            font-size: 14px;
            min-width: 220px;
            cursor: pointer;
        }
        .content {
            padding: 32px;
        }
        .content > *:first-child {
            margin-top: 0;
        }
        @media (max-width: 1024px) {
            .layout {
                flex-direction: column;
            }
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                border-right: none;
                border-bottom: 1px solid #e5e7eb;
            }
            nav {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 6px;
            }
            .content {
                padding: 20px;
            }
            .topbar {
                padding: 12px 20px;
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }
            .topbar-controls {
                justify-content: space-between;
                flex-wrap: wrap;
            }
            .topbar-shop-select {
                min-width: 0;
                width: 100%;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="layout">
        <aside class="sidebar">
            <div class="brand">
                <div class="brand-icon">S</div>
                <div class="brand-text">
                    <strong>Shopee Admin</strong>
                    <span>MVP operations</span>
                </div>
            </div>
            <nav>
                <div class="nav-section">
                    <div class="nav-title">Overview</div>
                    <a href="{{ route('admin.shopee.shops.index') }}" class="nav-link {{ request()->routeIs('admin.shopee.shops.*') ? 'active' : '' }}">
                        <span class="nav-icon"></span>
                        Shop management
                    </a>
                    <a href="{{ route('admin.orders.index') }}" class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                        <span class="nav-icon"></span>
                        Orders
                    </a>
                    <a href="{{ route('admin.items.index') }}" class="nav-link {{ request()->routeIs('admin.items.*') ? 'active' : '' }}">
                        <span class="nav-icon"></span>
                        Products
                    </a>
                </div>
                <div class="nav-section">
                    <div class="nav-title">Marketing</div>
                    <a href="{{ route('admin.ads.index') }}" class="nav-link {{ request()->routeIs('admin.ads.*') ? 'active' : '' }}">
                        <span class="nav-icon"></span>
                        Shopee ads
                    </a>
                    <a href="{{ route('admin.flash.index') }}" class="nav-link {{ request()->routeIs('admin.flash.*') ? 'active' : '' }}">
                        <span class="nav-icon"></span>
                        Flash deals
                    </a>
                    <a href="#" class="nav-link disabled" onclick="return false;">
                        <span class="nav-icon"></span>
                        Campaign tools (coming soon)
                    </a>
                </div>
                <div class="nav-section">
                    <div class="nav-title">Operations</div>
                    <a href="{{ route('admin.escrow.index') }}" class="nav-link {{ request()->routeIs('admin.escrow.*') ? 'active' : '' }}">
                        <span class="nav-icon"></span>
                        Escrow & settlement
                    </a>
                    <a href="#" class="nav-link disabled" onclick="return false;">
                        <span class="nav-icon"></span>
                        Support center (planned)
                    </a>
                </div>
                <div class="nav-section">
                    <div class="nav-title">Tools</div>
                    <a href="{{ route('shopee.diagnostics') }}" class="nav-link {{ request()->routeIs('shopee.diagnostics') ? 'active' : '' }}">
                        <span class="nav-icon"></span>
                        Shopee diagnostics
                    </a>
                    <a href="#" class="nav-link disabled" onclick="return false;">
                        <span class="nav-icon"></span>
                        Notes (planned)
                    </a>
                </div>
            </nav>
        </aside>
        <div class="content-shell">
            <header class="topbar">
                <div class="topbar-heading">
                    <h1>@yield('title', 'Dashboard')</h1>
                    <span class="topbar-meta">{{ now()->format('d/m/Y H:i') }}</span>
                    @php($env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production'))
                    <span class="topbar-meta">Shopee ENV: <strong style="color: {{ $env === 'sandbox' ? '#ea580c' : '#16a34a' }}">{{ strtoupper($env) }}</strong></span>
                </div>
                <div class="topbar-controls">
                    <form method="GET" action="{{ url()->current() }}" style="display:inline-flex; align-items:center; gap:8px;">
                        <label for="env-select" class="topbar-meta">ENV</label>
                        <select id="env-select" name="env" onchange="this.form.submit()" aria-label="Select environment">
                            <option value="sandbox" {{ $env === 'sandbox' ? 'selected' : '' }}>SANDBOX</option>
                            <option value="production" {{ $env === 'production' ? 'selected' : '' }}>PRODUCTION</option>
                        </select>
                    </form>
                    @if(isset($layoutShops) && $layoutShops->isNotEmpty())
                        <form method="POST" action="{{ route('admin.shopee.shops.switch') }}" class="topbar-shop-form">
                            @csrf
                            <select name="shop_id" class="topbar-shop-select" onchange="this.form.submit()" aria-label="Select active shop">
                                @foreach($layoutShops as $shop)
                                    <option value="{{ $shop->shop_id }}" {{ (string) $layoutActiveShopId === (string) $shop->shop_id ? 'selected' : '' }}>
                                        {{ $shop->name ?? ('Shop ' . $shop->shop_id) }} ({{ $shop->shop_id }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @else
                        <span class="topbar-meta">No shop linked</span>
                    @endif
                </div>
            </header>
            <main class="content">
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>

