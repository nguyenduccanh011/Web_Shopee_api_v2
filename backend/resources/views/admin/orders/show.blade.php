@extends('layouts.admin')

@section('title', 'Order ' . ($orderSn ?? 'Detail'))

@push('styles')
<style>
    :root { color-scheme: light dark; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
    body { margin: 0; padding: 0; background: #f5f5f5; color: #111; }
    .page { max-width: 1200px; margin: 0 auto; padding: 24px; }
    .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 20px; }
    .header { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; }
    .header h1 { margin: 0 0 6px 0; font-size: 22px; }
    .muted { color: #6b7280; font-size: 13px; }
    .actions { display: flex; gap: 10px; flex-wrap: wrap; }
    a.button, button { padding: 8px 12px; border-radius: 8px; border: 1px solid #d1d5db; background: #e5e7eb; color: #111; text-decoration: none; font-size: 14px; cursor: pointer; }
    .primary { background: #2563eb; color: #fff; border-color: #2563eb; }
    .grid { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; }
    @media (max-width: 1024px) { .grid { grid-template-columns: 1fr; } }
    table { width: 100%; border-collapse: collapse; }
    thead th { text-align: left; padding: 8px; font-size: 13px; color: #4b5563; border-bottom: 1px solid #e5e7eb; }
    tbody td { padding: 8px; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
    .section { margin-top: 8px; }
    .section h2 { font-size: 18px; margin: 0 0 8px 0; }
    .kv { display: grid; grid-template-columns: 180px 1fr; gap: 6px 12px; }
    .kv div { padding: 4px 0; }
    .pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #e0f2fe; color: #0c4a6e; }
    .mono { white-space: pre-wrap; background: #111827; color: #d1d5db; padding: 12px; border-radius: 8px; font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace; max-height: 420px; overflow: auto; }
    .status { display: none; font-size: 14px; }
    .status.error { color: #991b1b; }
    .status.loading { color: #2563eb; }
    .badge { display: inline-flex; align-items: center; padding: 2px 6px; border-radius: 999px; font-size: 11px; background: #fde68a; color: #92400e; margin-left: 6px; }
    .shop-switch { display:flex; gap:12px; align-items:center; }
    .shop-switch select { padding: 8px 12px; border-radius: 8px; border: 1px solid #d1d5db; font-size: 14px; }
    .right-pane .section { margin-bottom: 16px; }
    .small { font-size: 12px; color:#6b7280; }
    .backlink { text-decoration: none; color: #2563eb; }
    .backlink:hover { text-decoration: underline; }
    .toolbar { display:flex; justify-content: space-between; align-items:center; margin-top: 8px; }
    .toolbar .left { display:flex; gap:8px; align-items:center; }
</style>
@endpush

@section('content')
<div class="page">
    <div class="card">
        <div class="header">
            <div>
                <a href="{{ route('admin.orders.index') }}" class="backlink">← Back to Orders</a>
                <h1>Order <span id="h-order-sn">{{ $orderSn }}</span> <span id="h-status" class="pill" style="display:none;"></span></h1>
                <div class="muted" id="h-updated">Loading...</div>
            </div>
            <div class="shop-switch">
                <form method="POST" action="{{ route('admin.shopee.shops.switch') }}">
                    @csrf
                    <select name="shop_id" onchange="this.form.submit()">
                        @foreach($shops as $shop)
                            <option value="{{ $shop->shop_id }}" {{ $activeShopId === $shop->shop_id ? 'selected' : '' }}>
                                {{ $shop->name ?? ('Shop ' . $shop->shop_id) }} ({{ $shop->shop_id }})
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
        <div class="toolbar">
            <div class="left">
                <span id="status-loading" class="status loading">Loading order...</span>
                <span id="status-error" class="status error"></span>
            </div>
            <div class="actions">
                <a class="button" href="{{ url('/api/orders/' . urlencode($orderSn)) }}" target="_blank">Open JSON</a>
                <button class="primary" id="refresh-btn">Refresh</button>
            </div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="section">
                <h2>Overview</h2>
                <div class="kv" id="kv-overview"></div>
            </div>

            <div class="section">
                <h2>Buyer</h2>
                <div class="kv" id="kv-buyer"></div>
            </div>

            <div class="section">
                <h2>Recipient</h2>
                <div class="kv" id="kv-recipient"></div>
            </div>

            <div class="section">
                <h2>Items</h2>
                <table id="items-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Model</th>
                            <th>Qty</th>
                            <th>Original</th>
                            <th>Discounted</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <div class="section">
                <h2>Packages</h2>
                <table id="packages-table">
                    <thead>
                        <tr>
                            <th>Package #</th>
                            <th>Tracking</th>
                            <th>Status</th>
                            <th>Logistics</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <div class="card right-pane">
            <div class="section">
                <h2>Escrow summary</h2>
                <div id="escrow-summary" class="kv"></div>
                <div class="small" id="escrow-status">Loading escrow...</div>
            </div>
            <div class="section">
                <h2>Raw payload</h2>
                <div id="payload" class="mono">(hidden)</div>
                <div class="actions" style="margin-top:8px;">
                    <button id="toggle-payload">Toggle payload</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const apiBase = "{{ $apiBaseUrl }}";
const orderSn = @json($orderSn);
const activeShopId = @json($activeShopId);
const currentEnv = "{{ config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production') }}";
let showPayload = false;

const fmtCurrency = (v, c) => (v == null ? '-' : new Intl.NumberFormat(undefined, { style: 'currency', currency: c || 'VND', maximumFractionDigits: 2 }).format(v));
const setText = (el, txt) => { const node = document.getElementById(el); if (node) node.textContent = txt ?? ''; };
const setHtml = (el, html) => { const node = document.getElementById(el); if (node) node.innerHTML = html ?? ''; };
const show = (el) => { const node = document.getElementById(el); if (node) node.style.display = ''; };
const hide = (el) => { const node = document.getElementById(el); if (node) node.style.display = 'none'; };

async function loadOrder() {
    hide('status-error'); show('status-loading');
    try {
        const res = await fetch(`${apiBase}/${encodeURIComponent(orderSn)}?include=payload`, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error(`Order request failed (${res.status})`);
        const data = await res.json();
        const o = data.order;
        // header
        const pill = document.getElementById('h-status');
        if (pill) { pill.style.display = 'inline-flex'; pill.textContent = o.order_status || '-'; }
        setText('h-updated', `Updated: ${o.update_time || '-'} | Placed: ${o.create_time || '-'}`);
        // overview
        const kv = [
            ['Order number', o.order_sn],
            ['Status', `<span class="pill">${o.order_status || '-'}</span>`],
            ['Total', fmtCurrency(o.total_amount, o.currency)],
            ['Payment method', o.payment_method || '-'],
            ['COD', o.cod ? 'Yes' : 'No'],
            ['Carrier', o.shipping_carrier || '-'],
            ['Ship by', o.ship_by_date || '-'],
            ['Pay time', o.pay_time || '-'],
            ['Region', o.region || '-'],
        ];
        setHtml('kv-overview', kv.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));
        // buyer
        const b = o.buyer || {};
        const kvB = [ ['Username', b.username], ['User ID', b.user_id], ['Note', b.note || '-'], ['Message to seller', b.message_to_seller || '-'] ];
        setHtml('kv-buyer', kvB.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));
        // recipient
        const r = o.recipient || {};
        const kvR = [ ['Name', r.name], ['Phone', r.phone], ['Address', r.full_address], ['City', r.city], ['District', r.district], ['Zipcode', r.zipcode] ];
        setHtml('kv-recipient', kvR.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));
        // items
        const itemsBody = document.querySelector('#items-table tbody');
        itemsBody.innerHTML = (o.items || []).map(it => `
            <tr>
                <td>${it.item_name || '-'}<div class="small">${it.item_sku || ''}</div></td>
                <td>${it.model_name || '-'}<div class="small">${it.model_sku || ''}</div></td>
                <td>${it.quantity ?? '-'}</td>
                <td>${fmtCurrency(it.original_price, o.currency)}</td>
                <td>${fmtCurrency(it.discounted_price, o.currency)}</td>
                <td>${fmtCurrency(it.total_price, o.currency)}</td>
            </tr>`).join('');
        // packages
        const pkBody = document.querySelector('#packages-table tbody');
        pkBody.innerHTML = (o.packages || []).map(pk => `
            <tr>
                <td>${pk.package_number || '-'}</td>
                <td>${pk.tracking_number || '-'}</td>
                <td>${pk.package_status || '-'}</td>
                <td>${pk.shipping_carrier || '-'}</td>
            </tr>`).join('');
        // payload
        const payloadEl = document.getElementById('payload');
        payloadEl.textContent = showPayload ? JSON.stringify(o.raw_payload ?? {}, null, 2) : '(hidden)';
    } catch (e) {
        setText('status-error', e.message || 'Failed to load order'); show('status-error');
    } finally { hide('status-loading'); }
}

async function loadEscrow() {
    const el = document.getElementById('escrow-summary');
    const st = document.getElementById('escrow-status');
    st.textContent = 'Loading escrow...';
    try {
        const params = new URLSearchParams();
        if (activeShopId !== null && activeShopId !== undefined) params.set('shop_id', activeShopId);
        params.set('env', currentEnv);
        const res = await fetch(`${apiBase}/${encodeURIComponent(orderSn)}/escrow?${params.toString()}`, { headers: { Accept: 'application/json' } });
        if (!res.ok) {
            let msg = `Escrow request failed (${res.status})`;
            try {
                const err = await res.json();
                if (err && err.message) msg = err.message;
            } catch (_) {}
            throw new Error(msg);
        }
        const data = await res.json();
        const escrow = data.escrow || {};
        const s = escrow.order_income || {};
        const fields = [
            ['escrow_amount', 'Escrow amount'],
            ['escrow_amount_after_adjustment', 'Escrow after adjustments'],
            ['buyer_total_amount', 'Buyer total amount'],
            ['coins', 'Coins used'],
            ['commission_fee', 'Commission fee'],
            ['service_fee', 'Service fee'],
            ['seller_transaction_fee', 'Seller transaction fee'],
            ['actual_shipping_fee', 'Actual shipping fee'],
            ['shopee_shipping_rebate', 'Shopee shipping rebate'],
        ];
        el.innerHTML = fields.map(([k, label]) => `<div class="muted">${label}</div><div>${s[k] ?? '-'}</div>`).join('');
        st.textContent = data.request_id ? `Fetched (request ${data.request_id})` : '';
    } catch (e) {
        el.innerHTML = '';
        st.textContent = e.message || 'Failed to load escrow';
    }
}

document.getElementById('refresh-btn').addEventListener('click', (e) => { e.preventDefault(); loadOrder(); loadEscrow(); });
  document.getElementById('toggle-payload').addEventListener('click', (e) => {
      e.preventDefault();
      showPayload = !showPayload; loadOrder();
  });

// initial
loadOrder();
loadEscrow();
</script>
@endpush
