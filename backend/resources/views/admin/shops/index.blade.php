@extends('layouts.admin')

@section('title', 'Shopee Shops')

@push('styles')
<style>
    .page { max-width: 960px; margin: 0 auto; }
    h1 { margin-bottom: 16px; }
    .card { background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.06); margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 10px; text-align: left; border-bottom: 1px solid #e5e7eb; }
    th { font-size: 13px; color: #4b5563; text-transform: uppercase; letter-spacing: .05em; }
    tr:hover { background: #f9fafb; }
    .actions { display: flex; gap: 12px; align-items: center; margin-top: 12px; flex-wrap: wrap; }
    select, button { padding: 10px 12px; border-radius: 8px; border: 1px solid #d1d5db; font-size: 14px; }
    button { background: #2563eb; color: #fff; border: none; cursor: pointer; }
    button:hover { background: #1d4ed8; }
    .button-secondary { display: inline-flex; align-items: center; justify-content: center; background: #059669; color: #fff; padding: 10px 12px; border-radius: 8px; border: none; cursor: pointer; text-decoration: none; }
    .button-secondary:hover { background: #047857; color: #fff; }
    .button-secondary.disabled { background: #9ca3af; cursor: not-allowed; }
    .button-secondary.disabled:hover { background: #9ca3af; }
    .hint { font-size: 13px; color: #374151; margin-top: 8px; }
    .meta { font-size: 12px; color: #6b7280; }
    .meta.warning { color: #b91c1c; }
    .status { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; }
    .status.success { background: #dcfce7; color: #166534; }
    .status.error { background: #fee2e2; color: #991b1b; }
</style>
@endpush

@section('content')
<div class="page">
    <h1>Shopee Shops</h1>

    @if(session('status'))
        <div class="status {{ session('status.success') ? 'success' : 'error' }}">
            {{ session('status.message') }}
        </div>
    @endif

    <div class="card">
        <h2>Active shop</h2>
        <form method="POST" action="{{ route('admin.shopee.shops.switch') }}" class="actions">
            @csrf
            <select name="shop_id">
                @foreach($shops as $shop)
                    <option value="{{ $shop->shop_id }}" {{ $activeShopId === $shop->shop_id ? 'selected' : '' }}>
                        {{ $shop->name ?? 'Shop ' . $shop->shop_id }} ({{ $shop->shop_id }})
                    </option>
                @endforeach
            </select>
            <button type="submit">Set active</button>
        </form>
        <div class="actions">
            @if($redirectUrl)
                <a href="{{ route('admin.shopee.shops.authorize', ['redirect_url' => $redirectUrl]) }}" target="_blank" class="button-secondary">Authorize new shop</a>
            @else
                <span class="button-secondary disabled">Authorize new shop</span>
            @endif
            <span class="meta">Opens the Shopee authorization flow in a new tab.</span>
        </div>
        <p class="hint">After Shopee redirects back, refresh this page to load the new shop.</p>
        @if(!$redirectUrl)
            <p class="meta warning">Configure <code>SHOPEE_REDIRECT_URL</code> in <code>.env</code> before starting the authorization.</p>
        @endif
    </div>

    <div class="card">
        <h2>Authorized shops</h2>
        <div class="actions">
            @if($redirectUrl)
                <a href="{{ route('admin.shopee.shops.authorize', ['redirect_url' => $redirectUrl]) }}" target="_blank" class="button-secondary">Authorize new shop</a>
            @else
                <span class="button-secondary disabled">Authorize new shop</span>
            @endif
            <span class="meta">Opens the Shopee authorization flow in a new tab.</span>
        </div>
        @if($shops->isEmpty())
            <p class="meta">No shops authorized yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Shop ID</th>
                        <th>Name</th>
                        <th>Region</th>
                        <th>Status</th>
                        <th>Authorized at</th>
                        <th>Last synced</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($shops as $shop)
                        <tr @if($activeShopId === $shop->shop_id) style="background:#e0f2fe;" @endif>
                            <td>{{ $shop->shop_id }}</td>
                            <td>{{ $shop->name ?? '-' }}</td>
                            <td>{{ $shop->region ?? '-' }}</td>
                            <td>{{ $shop->status ?? '-' }}</td>
                            <td>{{ $shop->last_authorized_at?->toIso8601String() ?? '-' }}</td>
                            <td>{{ $shop->last_synchronized_at?->toIso8601String() ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
