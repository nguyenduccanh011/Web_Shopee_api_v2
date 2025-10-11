@extends('layouts.admin')

@section('title', 'Chi tiết đơn hàng ' . ($orderSn ?? ''))

@push('styles')
<style>
    :root { color-scheme: light; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
    body { margin: 0; background: #f5f6fa; color: #1f2937; }
    .page { max-width: 1200px; margin: 0 auto; padding: 24px; }
    .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 20px; }
    .header { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; }
    .header h1 { margin: 0 0 6px 0; font-size: 22px; }
    .muted { color: #6b7280; font-size: 13px; }
    .actions { display: flex; gap: 10px; flex-wrap: wrap; }
    a.button, button { padding: 8px 12px; border-radius: 8px; border: 1px solid #d1d5db; background: #e5e7eb; color: #111; text-decoration: none; font-size: 14px; cursor: pointer; }
    .primary { background: #2563eb; color: #fff; border-color: #2563eb; }
    .grid-2 { display: grid; grid-template-columns: 1fr 340px; gap: 16px; align-items: start; }
    @media (max-width: 1024px) { .grid-2 { grid-template-columns: 1fr; } }
    .sticky { position: sticky; top: 16px; }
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
    /* Timeline */
    .timeline { position: relative; margin-top: 6px; padding-left: 18px; }
    .timeline::before { content: ""; position: absolute; left: 7px; top: 0; bottom: 0; width: 2px; background: #e5e7eb; }
    .tl-item { position: relative; padding: 8px 0 8px 12px; }
    .tl-item::before { content: ""; position: absolute; left: -2px; top: 14px; width: 10px; height: 10px; border-radius: 999px; background: #d1d5db; border: 2px solid #fff; box-shadow: 0 0 0 1px #e5e7eb; }
    .tl-item.latest::before { background: #10b981; box-shadow: 0 0 0 1px #10b98122; }
    .tl-title { font-weight: 600; color: #111827; }
    .tl-time { font-size: 12px; color: #6b7280; margin-top: 2px; }
    .tl-item.hidden { display: none; }
    .tl-toolbar { display:flex; justify-content: space-between; align-items:center; margin-top: 6px; }
    .link { color:#2563eb; text-decoration:none; font-size:12px; }
    .link:hover { text-decoration:underline; }
    /* Revenue block */
    /* Make revenue label/value columns 2/3 vs 1/3 */
    .kv-revenue { grid-template-columns: 2fr 1fr; }
    .kv-revenue .val { text-align: right; }
    .rv-row.small .lab { font-size: 12px; color:#6b7280; }
    .rv-row.small .val { font-size: 12px; color:#6b7280; }
    .rv-total .val span { font-size: 18px; font-weight: 700; }
    /* Bold for primary rows applied directly on each cell */
    .rv-bold { font-weight: 600; color: #111827; }
    /* Emphasize total row: label and value both bold + dark */
    .rv-total .lab, .rv-total .val { font-weight: 700; color: #111827; }
    .final-card .amount { font-size: 24px; font-weight: 800; color: #ef4444; text-align: right; }
    .final-grid { display: grid; grid-template-columns: 7fr 3fr; align-items: baseline; gap: 8px; }
    .final-grid .lab { font-size: 16px; font-weight: 700; color: #111827; }
</style>
@endpush

@section('content')
<div class="page">
    <div class="card">
        <div class="header">
            <div>
                <a href="{{ route('admin.orders.index') }}" class="backlink">← Quay lại danh sách đơn</a>
                <h1>Đơn hàng <span id="h-order-sn">{{ $orderSn }}</span> <span id="h-status" class="pill" style="display:none;"></span></h1>
                <div class="muted" id="h-updated">Đang tải...</div>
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
                <span id="status-loading" class="status loading">Đang tải đơn hàng...</span>
                <span id="status-error" class="status error"></span>
            </div>
            <div class="actions">
                <a class="button" href="{{ url('/api/orders/' . urlencode($orderSn)) }}" target="_blank">Xem JSON</a>
                <button class="primary" id="refresh-btn">Làm mới</button>
            </div>
        </div>
    </div>

    <div class="grid-2">
        <div class="left">
            <div class="card">
                <div class="section">
                    <h2>Tình trạng vận chuyển</h2>
                    <div class="kv" id="kv-ship"></div>
                    <div id="ship-timeline" class="timeline" style="margin-top:10px;"></div>
                    <div class="tl-toolbar">
                        <a id="tl-toggle" href="#" class="link" style="display:none;">Xem thêm</a>
                        <a id="tl-json" href="#" class="link" target="_blank" style="display:none;">Xem tracking JSON</a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="section">
                    <h2>Thông tin đơn hàng</h2>
                    <div class="kv" id="kv-order"></div>
                    <div id="first-item" style="display:flex; gap:12px; align-items:center; margin-top:8px;">
                        <img id="first-image" src="" alt="Ảnh sản phẩm" style="width:56px; height:56px; object-fit:cover; border-radius:6px; display:none;"/>
                        <div class="small" id="total-items"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="section">
                    <h2>Thông tin thanh toán</h2>
                    <table id="payment-items" style="margin-top:8px;">
                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Sản phẩm</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="section">
                    <h2>Điều chỉnh đặt hàng</h2>
                    <table id="adjustments-table">
                        <thead>
                            <tr>
                                <th>Ngày hoàn thành</th>
                                <th>Lý do điều chỉnh</th>
                                <th>Số tiền thanh toán</th>
                            </tr>
                        </thead>
                        <tbody><tr><td colspan="3" class="small">Chưa có dữ liệu</td></tr></tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="section">
                    <h2>Payload gốc</h2>
                    <div id="payload" class="mono">(ẩn)</div>
                    <div class="actions" style="margin-top:8px;">
                        <button id="toggle-payload">Ẩn/Hiện payload</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="right">
            <div class="card">
                <div class="section" style="margin-top:0;">
                    <div class="toolbar" style="margin:0;">
                        <h2 style="margin:0;">Chi tiết doanh thu</h2>
                        <a id="rv-toggle" href="#" class="link" style="font-size:12px;">Ẩn chi tiết doanh thu</a>
                    </div>
                    <div class="kv kv-revenue" id="kv-revenue"></div>
                </div>
            </div>

            <div class="card final-card">
                <div class="section" style="margin-top:0;">
                    <div class="final-grid">
                        <div class="lab">Số tiền cuối cùng</div>
                        <div id="final-amount" class="amount">-</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="section">
                    <h2>Thanh toán của người mua</h2>
                    <div class="kv" id="kv-buyer-payment"></div>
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

const fmtNumber = (v) => (v == null ? '-' : String(v));
const setText = (el, txt) => { const node = document.getElementById(el); if (node) node.textContent = txt ?? ''; };
const setHtml = (el, html) => { const node = document.getElementById(el); if (node) node.innerHTML = html ?? ''; };
const show = (el) => { const node = document.getElementById(el); if (node) node.style.display = ''; };
const hide = (el) => { const node = document.getElementById(el); if (node) node.style.display = 'none'; };

// loadOrder copied from v1
async function loadOrder() {
    hide('status-error'); show('status-loading');
    try {
        const res = await fetch(`${apiBase}/${encodeURIComponent(orderSn)}?include=payload`, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error(`Order request failed (${res.status})`);
        const data = await res.json();
        const o = data.order;
        const pill = document.getElementById('h-status');
        if (pill) { pill.style.display = 'inline-flex'; pill.textContent = o.order_status || '-'; }
        setText('h-updated', `Cập nhật: ${o.update_time || '-'} | Tạo: ${o.create_time || '-'}`);

        const firstPkg = (o.packages || [])[0] || {};
        const rawTracking = firstPkg.tracking_number || (firstPkg.payload && firstPkg.payload.tracking_number) || '';
        const pkgNo = firstPkg.package_number || (firstPkg.payload && firstPkg.payload.package_number) || '';
        const statusTxt = firstPkg.logistics_status || firstPkg.package_status || o.order_status || '';
        let trackingDisplay = rawTracking;
        if (!trackingDisplay) {
            const waiting = typeof statusTxt === 'string' && statusTxt.toUpperCase().includes('READY');
            if (waiting) trackingDisplay = pkgNo ? `Đang chờ cấp (mã gói: ${pkgNo})` : 'Đang chờ cấp';
            else trackingDisplay = pkgNo ? `Chưa có (${pkgNo})` : '-';
        }
        const shipKV = [
            ['Trạng thái', `<span class="pill">${firstPkg.logistics_status || firstPkg.package_status || o.order_status || '-'}</span>`],
            ['Đơn vị vận chuyển', firstPkg.shipping_carrier || o.shipping_carrier || '-'],
            ['Mã vận đơn', trackingDisplay],
            ['Kênh vận chuyển', firstPkg.logistics_channel_id ?? '-'],
        ];
        setHtml('kv-ship', shipKV.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));

        const b = o.buyer || {};
        const r = o.recipient || {};
        const orderKV = [
            ['Mã đơn hàng', o.order_sn],
            ['Người đặt hàng', b.username || '-'],
            ['SĐT người nhận', r.phone || '-'],
            ['Địa chỉ nhận hàng', r.full_address || '-'],
            ['Giao bởi', firstPkg.shipping_carrier || o.shipping_carrier || '-'],
            ['Mã vận đơn', trackingDisplay],
        ];
        setHtml('kv-order', orderKV.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));

        const items = o.items || [];
        const totalQty = items.reduce((s, it) => s + (Number(it.quantity) || 0), 0);
        const first = items[0] || {};
        const imgUrl = (first.payload && first.payload.image_info && first.payload.image_info.image_url)
            || ((o.raw_payload && o.raw_payload.item_list && o.raw_payload.item_list[0] && o.raw_payload.item_list[0].image_info) ? o.raw_payload.item_list[0].image_info.image_url : '')
            || '';
        const imgEl = document.getElementById('first-image');
        if (imgUrl) { imgEl.src = imgUrl; imgEl.style.display = 'block'; } else { imgEl.style.display = 'none'; }
        setText('total-items', `Tổng số sản phẩm: ${totalQty || items.length || 0}`);

        const tbody = document.querySelector('#payment-items tbody');
        tbody.innerHTML = items.map((it, idx) => {
            const name = it.item_name || '-';
            const variant = it.model_name ? `Phân loại: ${it.model_name}` : '';
            const iurl = (it.payload && it.payload.image_info && it.payload.image_info.image_url) || '';
            const price = it.discounted_price ?? it.original_price;
            const qty = it.quantity ?? 0;
            const total = (it.total_price != null) ? it.total_price : (price != null ? Number(price) * Number(qty) : null);
            return `
                <tr>
                    <td>${idx + 1}</td>
                    <td>
                        <div style=\"display:flex; gap:8px; align-items:center;\">
                            ${iurl ? `<img src='${iurl}' alt='' style='width:40px;height:40px;border-radius:6px;object-fit:cover;'/>` : ''}
                            <div>
                                <div><strong>${name}</strong></div>
                                <div class='small'>${variant}</div>
                            </div>
                        </div>
                    </td>
                    <td>${price ?? '-'}</td>
                    <td>${qty}</td>
                    <td>${total ?? '-'}</td>
                </tr>`;
        }).join('');

        const payloadEl = document.getElementById('payload');
        payloadEl.textContent = showPayload ? JSON.stringify(o.raw_payload ?? {}, null, 2) : '(ẩn)';

        hide('status-loading');
    } catch (e) {
        hide('status-loading');
        const err = document.getElementById('status-error');
        if (err) { err.style.display = 'inline'; err.textContent = e?.message || String(e); }
    }
}

async function loadEscrow() {
    try {
        const params = new URLSearchParams();
        if (activeShopId !== null && activeShopId !== undefined) params.set('shop_id', activeShopId);
        params.set('env', currentEnv);
        const res = await fetch(`${apiBase}/${encodeURIComponent(orderSn)}/escrow?${params.toString()}`, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error('Escrow not available');
        const data = await res.json();
        const escrow = data.escrow || {};

        const s = escrow.order_income || {};
        const sellerKV = [
            ['Tổng tiền sản phẩm', `<div class="val">${fmtNumber(s.merchant_subtotal ?? s.order_discounted_price)}</div>`],
            ['Tổng phí vận chuyển ước tính', `<div class="val">${fmtNumber(s.final_shipping_fee ?? s.estimated_shipping_fee)}</div>`],
            ['Trợ giá vận chuyển (ước tính)', `<div class="val">${fmtNumber(s.shopee_shipping_rebate != null ? -Math.abs(Number(s.shopee_shipping_rebate)) : null)}</div>`],
            ['Phụ phí cố định', `<div class="val">${fmtNumber(s.commission_fee)}</div>`],
            ['Phí dịch vụ', `<div class="val">${fmtNumber(s.service_fee)}</div>`],
            ['Phí thanh toán', `<div class="val">${fmtNumber(s.payment_fee)}</div>`],
        ];

        const detail = sellerKV.map(([k, v]) => `<div class='rv-row small'><div class='lab muted'>${k}</div><div class='val'>${v ?? '-'}</div></div>`).join('');
        const total = `<div class='rv-row rv-total'><div class='lab'>Doanh thu đơn hàng ước tính</div><div class='val'><span>${fmtNumber(s.seller_income)}</span></div></div>`;
        const el = document.getElementById('kv-revenue');
        if (el) el.innerHTML = detail + total;

        const finalKV = [
            ['Tổng phụ dịch vụ giá trị gia tăng cho người mua', fmtNumber(escrow.buyer_payment_info?.value_added_service ?? 0)],
            ['Doanh thu đơn hàng ước tính', `<strong>${fmtNumber(s.seller_income)}</strong>`],
        ];
        setHtml('kv-final', finalKV.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));

        const bpay = escrow.buyer_payment_info || {};
        const buyerKV = [
            ['Giá sản phẩm', fmtNumber(bpay.merchant_subtotal ?? s.order_discounted_price)],
            ['Phí vận chuyển Người mua trả', fmtNumber(bpay.shipping_fee ?? s.buyer_paid_shipping_fee)],
            ['Shopee voucher', fmtNumber(bpay.shopee_voucher)],
            ['Mã giảm giá của shop', fmtNumber(bpay.seller_voucher)],
            ['Đã dùng Shopee Xu', fmtNumber(bpay.shopee_coins_redeemed)],
            ['Tổng tiền thanh toán', fmtNumber(bpay.buyer_total_amount ?? s.buyer_total_amount)],
        ];
        setHtml('kv-buyer-payment', buyerKV.map(([k,v]) => `<div class="muted">${k}</div><div>${v ?? '-'}</div>`).join(''));

    } catch (e) {
        setHtml('kv-revenue', '');
    }
  }

  // Detailed escrow override to keep legacy breakdown rows
  async function loadEscrow() {
      const el = document.getElementById('kv-revenue');
      try {
          const params = new URLSearchParams();
          if (activeShopId !== null && activeShopId !== undefined) params.set('shop_id', activeShopId);
          params.set('env', currentEnv);
          const res = await fetch(`${apiBase}/${encodeURIComponent(orderSn)}/escrow?${params.toString()}`, { headers: { Accept: 'application/json' } });
          if (!res.ok) {
              let msg = `Escrow request failed (${res.status})`;
              try { const err = await res.json(); if (err && err.message) msg = err.message; } catch (_) {}
              throw new Error(msg);
          }
          const data = await res.json();
          const escrow = data.escrow || {};
          const s = escrow.order_income || {};
          const bpay = escrow.buyer_payment_info || {};

          const tongTienSp = s.order_discounted_price ?? null;
          const tongPhiVC_UocTinh = s.final_shipping_fee ?? null;
          const phiVcNguoiMuaTra = s.buyer_paid_shipping_fee ?? null;
          const phiVcUocTinh = s.estimated_shipping_fee ?? null;
          const troGiaShopeeUocTinh = (s.shopee_shipping_rebate != null && !isNaN(Number(s.shopee_shipping_rebate))) ? -Math.abs(Number(s.shopee_shipping_rebate)) : null;
          const maGiamGiaShop = (s.seller_voucher_code && s.seller_voucher_code.length ? s.seller_voucher_code.join(', ') : (bpay.seller_voucher_code || ''));
          const triGiaVoucherShop = s.voucher_from_seller ?? bpay.seller_voucher ?? null;
          const phiCoDinh = s.service_fee ?? null;
          const phiDichVu = s.commission_fee ?? null;
          const phiThanhToan = (s.seller_transaction_fee ?? 0) + (s.credit_card_transaction_fee ?? 0);
          const tongPhuPhi = (Number(phiCoDinh||0) + Number(phiDichVu||0) + Number(phiThanhToan||0)) || null;
          const tongPhuDichVuGTGT_NguoiMua = bpay.total_tax_and_fees_amount ?? null;
          const doanhThuUocTinh = s.escrow_amount_after_adjustment ?? s.escrow_amount ?? null;

        const rows = [];
        const add = (label, value, kind='bold') => {
            const isSmall = kind === 'sub';
            const isTotal = kind === 'highlight';
            const cls = ['rv-row'];
            if (isSmall) cls.push('small');
            if (isTotal) cls.push('rv-total');
            if (!isSmall && !isTotal) cls.push('rv-bold');
            rows.push(`<div class=\"lab ${isSmall?'small muted':'muted'} ${cls.join(' ')}\">${label}</div>`+
                      `<div class=\"val ${isSmall?'small':''} ${cls.join(' ')}\">${value ?? '-'}</div>`);
        };
          add('Tổng tiền sản phẩm', fmtNumber(tongTienSp), 'bold');
          add('Tổng phí vận chuyển ước tính', fmtNumber(tongPhiVC_UocTinh), 'bold');
          add('Phí vận chuyển Người mua trả', fmtNumber(phiVcNguoiMuaTra), 'sub');
          add('Phí vận chuyển ước tính', fmtNumber(phiVcUocTinh), 'sub');
          add('Phí vận chuyển được trợ giá từ Shopee (ước tính)', fmtNumber(troGiaShopeeUocTinh), 'sub');
          add('Trợ giá', fmtNumber(triGiaVoucherShop), 'bold');
          if (maGiamGiaShop) add(`Mã giảm giá của shop (${maGiamGiaShop})`, fmtNumber(triGiaVoucherShop), 'sub');
          add('Phụ phí', fmtNumber(tongPhuPhi), 'bold');
          add('Phí cố định', fmtNumber(phiCoDinh), 'sub');
          add('Phí Dịch Vụ', fmtNumber(phiDichVu), 'sub');
          add('Phí thanh toán', fmtNumber(phiThanhToan), 'sub');
          add('Tổng phụ dịch vụ giá trị gia tăng cho người mua', fmtNumber(tongPhuDichVuGTGT_NguoiMua), 'bold');
          add('Doanh thu đơn hàng ước tính', `<span>${fmtNumber(doanhThuUocTinh)}</span>`, 'highlight');

          el.innerHTML = rows.join('');

          const rvToggle = document.getElementById('rv-toggle');
          const applyCollapse = (collapsed) => {
              const nodes = el.querySelectorAll('.rv-row');
              nodes.forEach(n => {
                  const isTotal = n.classList.contains('rv-total');
                  n.style.display = (!collapsed || isTotal) ? '' : 'none';
              });
              if (rvToggle) rvToggle.textContent = collapsed ? 'Hiện chi tiết doanh thu' : 'Ẩn chi tiết doanh thu';
          };
          if (rvToggle) {
              rvToggle.style.display = '';
              rvToggle.dataset.collapsed = 'false';
              rvToggle.onclick = (e) => { e.preventDefault(); const c = rvToggle.dataset.collapsed === 'true'; applyCollapse(!c); rvToggle.dataset.collapsed = (!c).toString(); };
              applyCollapse(false);
          }

          // Update only the highlighted final amount (no extra VAT service line)
          setText('final-amount', fmtNumber(doanhThuUocTinh));

          const buyerKV = [
              ['Giá sản phẩm', fmtNumber(bpay.merchant_subtotal ?? s.order_discounted_price)],
              ['Phí vận chuyển Người mua trả', fmtNumber(bpay.shipping_fee ?? s.buyer_paid_shipping_fee)],
              ['Shopee voucher', fmtNumber(bpay.shopee_voucher)],
              ['Mã giảm giá của shop', fmtNumber(bpay.seller_voucher)],
              ['Đã dùng Shopee Xu', fmtNumber(bpay.shopee_coins_redeemed)],
              ['Tổng tiền thanh toán', fmtNumber(bpay.buyer_total_amount ?? s.buyer_total_amount)],
          ];
          setHtml('kv-buyer-payment', buyerKV.map(([k,v]) => `<div class=\"muted\">${k}</div><div>${v ?? '-'}</div>`).join(''));

      } catch (e) {
          setHtml('kv-revenue', '');
      }
  }

  async function loadTracking() {
    try {
        const params = new URLSearchParams();
        if (activeShopId !== null && activeShopId !== undefined) params.set('shop_id', activeShopId);
        params.set('env', currentEnv);
        const resOrder = await fetch(`${apiBase}/${encodeURIComponent(orderSn)}?include=payload`, { headers: { Accept: 'application/json' } });
        if (!resOrder.ok) throw new Error('Order not found');
        const dataOrder = await resOrder.json();
        const o = dataOrder.order || {};
        const firstPkg = (o.packages || [])[0] || {};
        const pkgNo = firstPkg.package_number || (firstPkg.payload && firstPkg.payload.package_number) || undefined;
        if (pkgNo) params.set('package_number', pkgNo);

        const res = await fetch(`${apiBase}/${encodeURIComponent(orderSn)}/tracking?${params.toString()}`, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error('Không thể tải chi tiết vận chuyển');
        const payload = await res.json();
        const timeline = Array.isArray(payload.tracking_info) ? payload.tracking_info : [];

        const container = document.getElementById('ship-timeline');
        if (!container) return;
        if (timeline.length === 0) {
            container.innerHTML = '<div class="small">Chưa có dữ liệu chi tiết vận chuyển</div>';
            return;
        }

        timeline.sort((a,b) => (b.update_time||0) - (a.update_time||0));
        const fmtTime = (unixSec) => { if (!unixSec) return ''; try { const d = new Date(unixSec * 1000); return new Intl.DateTimeFormat('vi-VN', { year:'numeric', month:'2-digit', day:'2-digit', hour:'2-digit', minute:'2-digit', second:'2-digit' }).format(d);} catch(_) { return ''; } };

        const VISIBLE = 1;
        const pieces = timeline.map((it, idx) => {
            const t = fmtTime(it.update_time);
            const desc = it.description || '';
            const klass = idx === 0 ? 'tl-item latest' : 'tl-item';
            const hidden = idx >= VISIBLE ? ' hidden' : '';
            return `<div class="${klass}${hidden}">`+
                `<div class="tl-title">${desc}</div>`+
                `<div class="tl-time">${t}</div>`+
            `</div>`;
        });
        container.innerHTML = pieces.join('');

        const toggle = document.getElementById('tl-toggle');
        const hiddenExists = timeline.length > VISIBLE;
        if (toggle) {
            toggle.style.display = hiddenExists ? '' : 'none';
            toggle.textContent = 'Xem thêm';
            toggle.dataset.expanded = 'false';
            toggle.onclick = (e) => {
                e.preventDefault();
                const expanded = toggle.dataset.expanded === 'true';
                const nodes = container.querySelectorAll('.tl-item.hidden');
                nodes.forEach(n => n.style.display = expanded ? 'none' : 'block');
                toggle.textContent = expanded ? 'Xem thêm' : 'Thu gọn';
                toggle.dataset.expanded = expanded ? 'false' : 'true';
            };
        }

        const jsonLink = document.getElementById('tl-json');
        if (jsonLink) {
            const url = new URL(`${apiBase}/${encodeURIComponent(orderSn)}/tracking`, window.location.origin);
            if (activeShopId !== null && activeShopId !== undefined) url.searchParams.set('shop_id', activeShopId);
            url.searchParams.set('env', currentEnv);
            if (pkgNo) url.searchParams.set('package_number', pkgNo);
            jsonLink.href = url.toString();
            jsonLink.style.display = '';
        }
    } catch (_) {
        const container = document.getElementById('ship-timeline');
        if (container) container.innerHTML = '<div class="small">Không thể tải chi tiết vận chuyển</div>';
    }
}

document.getElementById('refresh-btn').addEventListener('click', (e) => { e.preventDefault(); loadOrder(); loadEscrow(); });
document.getElementById('toggle-payload').addEventListener('click', (e) => { e.preventDefault(); showPayload = !showPayload; loadOrder(); });

loadOrder();
loadEscrow();
loadTracking();
</script>
@endpush
