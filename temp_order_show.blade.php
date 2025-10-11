@extends('layouts.admin')

@section('title', 'Chi tiáº¿t Ä‘Æ¡n hÃ ng ' . ($orderSn ?? ''))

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
    .grid { display: grid; grid-template-columns: 1fr; gap: 16px; }
    table { width: 100%; border-collapse: collapse; }
    thead th { text-align: left; padding: 8px; font-size: 13px; color: #4b5563; border-bottom: 1px solid #e5e7eb; }
    tbody td { padding: 8px; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
    .section { margin-top: 8px; }
    .section h2 { font-size: 18px; margin: 0 0 8px 0; }
    .kv { display: grid; grid-template-columns: 240px 1fr; gap: 6px 12px; }
    .kv div { padding: 4px 0; }
    .pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #e0f2fe; color: #0c4a6e; }
    .mono { white-space: pre-wrap; background: #111827; color: #d1d5db; padding: 12px; border-radius: 8px; font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace; max-height: 420px; overflow: auto; }
    .status { display: none; font-size: 14px; }
    .status.error { color: #991b1b; }
    .status.loading { color: #2563eb; }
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
                <a href="{{ route('admin.orders.index') }}" class="backlink">â† Quay láº¡i danh sÃ¡ch Ä‘Æ¡n</a>
                <h1>ÄÆ¡n hÃ ng <span id="h-order-sn">{{ $orderSn }}</span> <span id="h-status" class="pill" style="display:none;"></span></h1>
                <div class="muted" id="h-updated">Äang táº£i...</div>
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
                <span id="status-loading" class="status loading">Äang táº£i Ä‘Æ¡n hÃ ng...</span>
                <span id="status-error" class="status error"></span>
            </div>
            <div class="actions">
                <a class="button" href="{{ url('/api/orders/' . urlencode($orderSn)) }}" target="_blank">Xem JSON</a>
                <button class="primary" id="refresh-btn">LÃ m má»›i</button>
            </div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="section">
                <h2>TÃ¬nh tráº¡ng váº­n chuyá»ƒn</h2>
                <div class="kv" id="kv-ship"></div>
            </div>

            <div class="section">
                <h2>ThÃ´ng tin Ä‘Æ¡n hÃ ng</h2>
                <div class="kv" id="kv-order"></div>
                <div id="first-item" style="display:flex; gap:12px; align-items:center; margin-top:8px;">
                    <img id="first-image" src="" alt="áº¢nh sáº£n pháº©m" style="width:56px; height:56px; object-fit:cover; border-radius:6px; display:none;"/>
                    <div class="small" id="total-items"></div>
                </div>
            </div>

            <div class="section">
                <h2>ThÃ´ng tin thanh toÃ¡n</h2>
                <table id="payment-items" style="margin-top:8px;">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Sáº£n pháº©m</th>
                            <th>ÄÆ¡n giÃ¡</th>
                            <th>Sá»‘ lÆ°á»£ng</th>
                            <th>ThÃ nh tiá»n</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>

                <div class="section" style="margin-top:12px;">
                    <h3>Chi tiáº¿t doanh thu</h3>
                    <div class="kv" id="kv-revenue"></div>
                </div>
            </div>

            <div class="section">
                <h2>Äiá»u chá»‰nh Ä‘áº·t hÃ ng</h2>
                <table id="adjustments-table">
                    <thead>
                        <tr>
                            <th>NgÃ y hoÃ n thÃ nh</th>
                            <th>LÃ½ do Ä‘iá»u chá»‰nh</th>
                            <th>Sá»‘ tiá»n thanh toÃ¡n</th>
                        </tr>
                    </thead>
                    <tbody><tr><td colspan="3" class="small">ChÆ°a cÃ³ dá»¯ liá»‡u</td></tr></tbody>
                </table>
            </div>

            <div class="section">
                <h2>Sá»‘ tiá»n cuá»‘i cÃ¹ng</h2>
                <div class="kv" id="kv-final"></div>
            </div>

            <div class="section">
                <h2>Thanh toÃ¡n cá»§a ngÆ°á»i mua</h2>
                <div class="kv" id="kv-buyer-payment"></div>
            </div>

            <div class="section">
                <h2>Payload gá»‘c</h2>
                <div id="payload" class="mono">(áº©n)</div>
                <div class="actions" style="margin-top:8px;">
                    <button id="toggle-payload">áº¨n/Hiá»‡n payload</button>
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

// Hiá»ƒn thá»‹ sá»‘ bÃ¬nh thÆ°á»ng (khÃ´ng Ä‘á»‹nh dáº¡ng tiá»n tá»‡)
const fmtNumber = (v) => (v == null ? '-' : String(v));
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
        // Header
        const pill = document.getElementById('h-status');
        if (pill) { pill.style.display = 'inline-flex'; pill.textContent = o.order_status || '-'; }
        setText('h-updated', `Cáº­p nháº­t: ${o.update_time || '-'} | Táº¡o: ${o.create_time || '-'}`);

        // Khá»‘i 1: TÃ¬nh tráº¡ng váº­n chuyá»ƒn
        const firstPkg = (o.packages || [])[0] || {};
        const shipKV = [
            ['Tráº¡ng thÃ¡i', `<span class="pill">${firstPkg.logistics_status || firstPkg.package_status || o.order_status || '-'}</span>`],
            ['ÄÆ¡n vá»‹ váº­n chuyá»ƒn', firstPkg.shipping_carrier || o.shipping_carrier || '-'],
            ['MÃ£ váº­n Ä‘Æ¡n', firstPkg.tracking_number || '-'],
            ['KÃªnh váº­n chuyá»ƒn', firstPkg.logistics_channel_id ?? '-'],
        ];
        setHtml('kv-ship', shipKV.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));

        // Khá»‘i 2: ThÃ´ng tin Ä‘Æ¡n hÃ ng
        const b = o.buyer || {};
        const r = o.recipient || {};
        const orderKV = [
            ['MÃ£ Ä‘Æ¡n hÃ ng', o.order_sn],
            ['NgÆ°á»i Ä‘áº·t hÃ ng', b.username || '-'],
            ['SÄT ngÆ°á»i nháº­n', r.phone || '-'],
            ['Äá»‹a chá»‰ nháº­n hÃ ng', r.full_address || '-'],
            ['Giao bá»Ÿi', firstPkg.shipping_carrier || o.shipping_carrier || '-'],
            ['MÃ£ váº­n Ä‘Æ¡n', firstPkg.tracking_number || '-'],
        ];
        setHtml('kv-order', orderKV.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));

        // áº¢nh sáº£n pháº©m Ä‘áº§u tiÃªn + tá»•ng sá»‘ sáº£n pháº©m
        const items = o.items || [];
        const totalQty = items.reduce((s, it) => s + (Number(it.quantity) || 0), 0);
        const first = items[0] || {};
        const imgUrl = (first.payload && first.payload.image_info && first.payload.image_info.image_url)
            || ((o.raw_payload && o.raw_payload.item_list && o.raw_payload.item_list[0] && o.raw_payload.item_list[0].image_info) ? o.raw_payload.item_list[0].image_info.image_url : '')
            || '';
        const imgEl = document.getElementById('first-image');
        if (imgUrl) { imgEl.src = imgUrl; imgEl.style.display = 'block'; } else { imgEl.style.display = 'none'; }
        setText('total-items', `Tá»•ng sá»‘ sáº£n pháº©m: ${totalQty || items.length || 0}`);

        // Khá»‘i 3: Báº£ng items thanh toÃ¡n
        const tbody = document.querySelector('#payment-items tbody');
        tbody.innerHTML = items.map((it, idx) => {
            const name = it.item_name || '-';
            const variant = it.model_name ? `PhÃ¢n loáº¡i: ${it.model_name}` : '';
            const iurl = (it.payload && it.payload.image_info && it.payload.image_info.image_url) || '';
            const price = it.discounted_price ?? it.original_price;
            const qty = it.quantity ?? 0;
            const total = (it.total_price != null) ? it.total_price : (price != null ? Number(price) * Number(qty) : null);
            return `
                <tr>
                    <td>${idx + 1}</td>
                    <td>
                        <div style=\"display:flex; gap:8px; align-items:center;\">
                            ${iurl ? `<img src=\"${iurl}\" alt=\"áº¢nh\" style=\"width:40px; height:40px; object-fit:cover; border-radius:6px;\"/>` : ''}
                            <div>
                                <div>${name}</div>
                                <div class=\"small\">${variant}</div>
                            </div>
                        </div>
                    </td>
                    <td>${fmtNumber(price)}</td>
                    <td>${fmtNumber(qty)}</td>
                    <td>${fmtNumber(total)}</td>
                </tr>`;
        }).join('');

        // Payload gá»‘c
        const payloadEl = document.getElementById('payload');
        payloadEl.textContent = showPayload ? JSON.stringify(o.raw_payload ?? {}, null, 2) : '(áº©n)';
    } catch (e) {
        setText('status-error', e.message || 'KhÃ´ng thá»ƒ táº£i Ä‘Æ¡n hÃ ng'); show('status-error');
    } finally { hide('status-loading'); }
}

async function loadEscrow() {
    const el = document.getElementById('kv-revenue');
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
        const bpay = escrow.buyer_payment_info || {};

        // Chi tiáº¿t doanh thu
        const tongTienSp = s.order_discounted_price ?? null;
        const tongPhiVC_UocTinh = s.final_shipping_fee ?? null; // theo yÃªu cáº§u
        const phiVcNguoiMuaTra = s.buyer_paid_shipping_fee ?? null;
        const phiVcUocTinh = s.estimated_shipping_fee ?? null;
        const troGiaShopeeUocTinh = s.shopee_shipping_rebate ?? null;
        const maGiamGiaShop = (s.seller_voucher_code && s.seller_voucher_code.length ? s.seller_voucher_code.join(', ') : (bpay.seller_voucher_code || ''));
        const triGiaVoucherShop = s.voucher_from_seller ?? bpay.seller_voucher ?? null;
        const phiCoDinh = s.service_fee ?? null;
        const phiDichVu = s.commission_fee ?? null;
        const phiThanhToan = (s.seller_transaction_fee ?? 0) + (s.credit_card_transaction_fee ?? 0);
        const tongPhuPhi = (Number(phiCoDinh||0) + Number(phiDichVu||0) + Number(phiThanhToan||0)) || null;
        const tongPhuDichVuGTGT_NguoiMua = bpay.total_tax_and_fees_amount ?? null;
        const doanhThuUocTinh = s.escrow_amount_after_adjustment ?? s.escrow_amount ?? null;

        const lines = [];
        lines.push(["Tá»•ng tiá»n sáº£n pháº©m", fmtNumber(tongTienSp)]);
        lines.push(["Tá»•ng phÃ­ váº­n chuyá»ƒn Æ°á»›c tÃ­nh", fmtNumber(tongPhiVC_UocTinh)]);
        lines.push(["â€” PhÃ­ váº­n chuyá»ƒn NgÆ°á»i mua tráº£", fmtNumber(phiVcNguoiMuaTra)]);
        lines.push(["â€” PhÃ­ váº­n chuyá»ƒn Æ°á»›c tÃ­nh", fmtNumber(phiVcUocTinh)]);
        lines.push(["â€” PhÃ­ váº­n chuyá»ƒn Ä‘Æ°á»£c trá»£ giÃ¡ tá»« Shopee Æ°á»›c tÃ­nh", fmtNumber(troGiaShopeeUocTinh)]);
        lines.push(["Trá»£ giÃ¡", maGiamGiaShop ? `MÃ£ giáº£m giÃ¡ cá»§a shop - ${maGiamGiaShop} (${fmtNumber(triGiaVoucherShop)})` : 'â€”']);
        lines.push(["Phá»¥ phÃ­", fmtNumber(tongPhuPhi)]);
        lines.push(["â€” PhÃ­ cá»‘ Ä‘á»‹nh", fmtNumber(phiCoDinh)]);
        lines.push(["â€” PhÃ­ Dá»‹ch Vá»¥", fmtNumber(phiDichVu)]);
        lines.push(["â€” PhÃ­ thanh toÃ¡n", fmtNumber(phiThanhToan)]);
        lines.push(["Tá»•ng phá»¥ dá»‹ch vá»¥ giÃ¡ trá»‹ gia tÄƒng cho ngÆ°á»i mua", fmtNumber(tongPhuDichVuGTGT_NguoiMua)]);
        lines.push(["Doanh thu Ä‘Æ¡n hÃ ng Æ°á»›c tÃ­nh", `<span style='font-size:18px; font-weight:700;'>${fmtNumber(doanhThuUocTinh)}</span>`]);
        el.innerHTML = lines.map(([k,v]) => `<div class=\"muted\" style=\"font-weight:700;\">${k}</div><div>${v ?? '-'}</div>`).join('');

        // Sá»‘ tiá»n cuá»‘i cÃ¹ng
        const finalKV = [ ["Doanh thu Ä‘Æ¡n hÃ ng cuá»‘i cÃ¹ng", fmtNumber(doanhThuUocTinh)] ];
        setHtml('kv-final', finalKV.map(([k,v]) => `<div class=\"muted\">${k}</div><div>${v ?? '-'}</div>`).join(''));

        // Thanh toÃ¡n cá»§a ngÆ°á»i mua
        const buyerKV = [
            ["Tá»•ng tiá»n sáº£n pháº©m", fmtNumber(bpay.merchant_subtotal ?? s.order_discounted_price)],
            ["PhÃ­ váº­n chuyá»ƒn ngÆ°á»i mua tráº£", fmtNumber(bpay.shipping_fee ?? s.buyer_paid_shipping_fee)],
            ["Shopee voucher", fmtNumber(bpay.shopee_voucher)],
            ["MÃ£ giáº£m giÃ¡ cá»§a shop", fmtNumber(bpay.seller_voucher)],
            ["ÄÃ£ dÃ¹ng Shopee Xu", fmtNumber(bpay.shopee_coins_redeemed)],
            ["Tá»•ng tiá»n thanh toÃ¡n", fmtNumber(bpay.buyer_total_amount ?? s.buyer_total_amount)],
        ];
        setHtml('kv-buyer-payment', buyerKV.map(([k,v]) => `<div class=\"muted\">${k}</div><div>${v ?? '-'}</div>`).join(''));

    } catch (e) {
        setHtml('kv-revenue', '');
        // im láº·ng khi khÃ´ng cÃ³ escrow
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


