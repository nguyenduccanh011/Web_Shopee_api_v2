@extends('layouts.admin')

@section('title', 'Shopee Orders Dashboard')

@push('styles')
<style>
:root {
            color-scheme: light dark;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        body { margin: 0; padding: 0; background: #f5f5f5; color: #111; }
        .page { max-width: 1200px; margin: 0 auto; padding: 24px; }
        h1 { margin-bottom: 16px; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; align-items: end; }
        label { font-weight: 600; display: block; margin-bottom: 4px; }
        input, select, button { width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; box-sizing: border-box; }
        button.primary { background: #2563eb; color: #fff; border: none; cursor: pointer; }
        button.secondary { background: #e5e7eb; border: none; cursor: pointer; }
        button.primary:disabled { background: #93c5fd; cursor: not-allowed; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        thead th { text-align: left; padding: 10px; font-size: 13px; color: #4b5563; border-bottom: 1px solid #e5e7eb; }
        tbody td { padding: 10px; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
        tbody tr:hover { background: #f9fafb; cursor: pointer; }
        tr.selected { background: #dbeafe; }
        tr.selected:hover { background: #bfdbfe; }
        .status-pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #e0f2fe; color: #0c4a6e; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; }
        .pagination { display: flex; gap: 8px; }
        .pagination button { width: auto; padding: 8px 12px; }
        .summary { font-size: 13px; color: #4b5563; }
        .detail { white-space: pre-wrap; background: #111827; color: #d1d5db; padding: 16px; border-radius: 8px; font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace; max-height: 420px; overflow-y: auto; }
        .split { display: grid; grid-template-columns: 1fr; gap: 16px; }
        .badge { display: inline-flex; align-items: center; padding: 2px 6px; border-radius: 999px; font-size: 11px; background: #fde68a; color: #92400e; margin-left: 6px; }
        .alert { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 12px; display: none; }
        .loading { font-size: 14px; color: #2563eb; display: none; }
        .section-header { display: flex; justify-content: space-between; align-items: baseline; margin-top: 24px; margin-bottom: 12px; }
        .section-header h2 { margin: 0; font-size: 18px; }
        .metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 12px; }
        .metric-card { background: #f3f4f6; border-radius: 8px; padding: 12px; display: flex; flex-direction: column; gap: 6px; }
        .metric-card span { font-size: 11px; text-transform: uppercase; color: #6b7280; letter-spacing: 0.05em; }
        .metric-card strong { font-size: 16px; color: #111827; }
        .subtle-text { font-size: 12px; color: #6b7280; margin-bottom: 12px; }
        /* Tabs */
        .tabs { display: flex; gap: 12px; border-bottom: 1px solid #e5e7eb; margin-bottom: 12px; }
        .tab-btn { background: transparent; border: none; padding: 10px 0; margin: 0 12px 0 0; color: #6b7280; font-weight: 600; cursor: pointer; border-bottom: 2px solid transparent; }
        .tab-btn.active { color: #111827; border-color: #ef4444; }
        .tab-btn .count { margin-left: 6px; color: #6b7280; font-weight: 500; }
        /* Card list */
        .order-list { display: flex; flex-direction: column; gap: 12px; }
        .order-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; display: grid; grid-template-columns: 2.6fr 1fr 1fr 1fr 0.8fr; gap: 12px; align-items: center; cursor: pointer; }
        .order-card:hover { border-color: #c7d2fe; background: #f9fafb; }
        .order-card .card-head {
            grid-column: 1 / -1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            /* Make header bar stand out and span full width */
            background: #eef2f7; /* slightly darker than card bg */
            border-bottom: 1px solid #e5e7eb;
            margin: -12px -12px 12px -12px; /* bleed to card edges */
            padding: 10px 12px;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }
        .buyer { display: inline-flex; align-items: center; gap: 8px; font-weight: 600; color: #111827; }
        .buyer-avatar { width: 24px; height: 24px; border-radius: 999px; background: #e5e7eb; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; color: #6b7280; }
        .order-code { font-size: 13px; color: #4b5563; }
        .order-card .product { display: flex; gap: 10px; align-items: center; }
        .thumb { width: 44px; height: 44px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e7eb; background: #f3f4f6; }
        .product .meta { display: flex; flex-direction: column; gap: 4px; }
        .product .title { font-weight: 600; color: #111827; }
        .product .note { font-size: 12px; color: #6b7280; }
        .order-card .col { display: flex; flex-direction: column; gap: 4px; }
        .order-sn { font-weight: 600; color: #2563eb; text-decoration: none; }
        .action-link { color: #2563eb; text-decoration: none; font-size: 13px; }
        .pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #e0f2fe; color: #0c4a6e; width: fit-content; }
        .toolbar .right { display: flex; gap: 8px; align-items: center; }
        .ghost { background: #f3f4f6; color: #111827; }
        /* Column header above list */
        .order-header { display: grid; grid-template-columns: 2.6fr 1fr 1fr 1fr 0.8fr; gap: 12px; align-items: center; padding: 10px 12px; color: #6b7280; font-weight: 600; background: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 10px; }
</style>
@endpush

@section('content')
<div class="page">
        <h1>Shopee Orders Dashboard</h1>
        @if(session('status'))
            @php($status = session('status'))
            <div class="card" style="background: {{ ($status['success'] ?? false) ? '#dcfce7' : '#fee2e2' }}; color: {{ ($status['success'] ?? false) ? '#166534' : '#991b1b' }};">
                {{ $status['message'] ?? '' }}
            </div>
        @endif
        <div class="card">
            <h2>Shop selector</h2>
            <form method="POST" action="{{ route('admin.shopee.shops.switch') }}" style="display:flex; gap:12px; align-items:center;">
                @csrf
                <select name="shop_id" style="width:auto;">
                    @foreach($shops as $shop)
                        <option value="{{ $shop->shop_id }}" {{ $activeShopId === $shop->shop_id ? "selected" : "" }}>
                            {{ $shop->name ?? ('Shop '. $shop->shop_id) }} ({{ $shop->shop_id }})
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="primary" style="width:auto;">Set active shop</button>
            </form>
            <div id="range-note" class="subtle-text" style="display:none; margin-top:6px;">
                Selected date range exceeds 15 days. The sync will run in multiple windows and may take longer.
            </div>
        </div>

        <div class="card">
            <h2>Danh sách đơn hàng</h2>
            <div class="alert" id="error-alert"></div>
            <div class="loading" id="loading-indicator">Đang tải đơn hàng...</div>
            <div class="tabs" id="status-tabs">
                <button type="button" class="tab-btn active" data-status="">Tất cả</button>
                <button type="button" class="tab-btn" data-status="UNPAID">Chờ xác nhận</button>
                <button type="button" class="tab-btn" data-status="READY_TO_SHIP">Chờ lấy hàng</button>
                <button type="button" class="tab-btn" data-status="SHIPPED">Đang giao</button>
                <button type="button" class="tab-btn" data-status="COMPLETED">Đã giao</button>
                <button type="button" class="tab-btn" data-status="TO_RETURN">Trả hàng/Hoàn tiền</button>
            </div>
            <form id="order-filters" class="filters">
                <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                <input type="hidden" id="status" name="status" value="">
                <div>
                    <label for="q_field">Tìm kiếm</label>
                    <select id="q_field" name="q_field">
                        <option value="order_sn" selected>Mã đơn hàng</option>
                        <option value="tracking_no">Mã vận đơn</option>
                        <option value="buyer">Người mua</option>
                        <option value="sku">SKU</option>
                    </select>
                </div>
                <div>
                    <label for="q">Nhập từ khóa</label>
                    <input type="text" id="q" name="q" placeholder="Nhập để tìm...">
                </div>
                <div>
                    <label for="from">Từ ngày</label>
                    <input type="date" id="from" name="from" value="{{ $defaultFrom }}">
                </div>
                <div>
                    <label for="to">Đến ngày</label>
                    <input type="date" id="to" name="to" value="{{ $defaultTo }}">
                </div>
                <div>
                    <label for="per_page">Số dòng/trang</label>
                    <select id="per_page" name="per_page">
                        <option value="20" selected>20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div style="display:flex; gap:8px;">
                    <button type="submit" class="primary" style="flex:1;">Áp dụng</button>
                    <button type="button" id="reset-filters" class="secondary" style="flex:1;">Đặt lại</button>
                </div>
            </form>
        </div>

        <div class="split">
            <div class="card">
                <div class="toolbar">
                    <div class="summary" id="result-summary">Đang hiển thị 0 đơn</div>
                    <div class="right">
                        <button type="button" class="secondary ghost" title="Chưa triển khai">Xuất</button>
                        <button type="button" class="secondary ghost" title="Chưa triển khai">Lịch sử Xuất Báo cáo</button>
                    </div>
                </div>
                <div class="toolbar" style="margin-top:8px;">
                    <div class="pagination" style="align-items:center; gap:12px;">
                        <form method="POST" action="{{ route('admin.orders.sync') }}" id="sync-form" style="display:inline-flex; gap:8px; align-items:center;">
                            @csrf
                            <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                            <input type="hidden" name="status" id="sync-status" value="">
                            <input type="hidden" name="from" id="sync-from" value="{{ $defaultFrom }}">
                            <input type="hidden" name="to" id="sync-to" value="{{ $defaultTo }}">
                            <button type="submit" class="secondary">Sync orders to DB</button>
                        </form>
                        <button type="button" id="prev-page" class="secondary" disabled>&larr; Prev</button>
                        <button type="button" id="next-page" class="secondary" disabled>Next &rarr;</button>
                    </div>
                </div>
                <div class="order-header">
                    <div>Sản phẩm</div>
                    <div>Tổng Đơn hàng</div>
                    <div>Trạng thái</div>
                    <div>Đơn vị vận chuyển</div>
                    <div>Thao tác</div>
                </div>
                <div class="order-list" id="orders-list" style="margin-top:8px;">
                    <div class="subtle-text">Không có dữ liệu</div>
                </div>
            </div>

            <div class="card">
                <div class="section-header">
                    <h2>Order detail</h2>
                    <span class="badge" id="detail-badge">Select an order</span>
                </div>
                <div class="detail" id="order-detail">Select an order to view details.</div>

                <div class="section-header">
                    <h2>Escrow breakdown</h2>
                    <span class="badge" id="escrow-badge">Select an order</span>
                </div>
                <div class="subtle-text" id="escrow-status">Select an order to load escrow detail.</div>
                <div class="metrics-grid" id="escrow-summary"></div>
                <div class="detail" id="escrow-detail">Escrow response will appear here.</div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const ordersApi = "{{ $apiBaseUrl }}";
const currentEnv = "{{ config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production') }}";
const orderDetailBase = "{{ $detailBaseUrl }}";
        const activeShopId = {{ $activeShopId ?? "null" }};
        const shopSelect = document.querySelector("#order-filters select[name='shop_id']");
        const shopHiddenSync = document.querySelector("#sync-form input[name='shop_id']");
        const filtersForm = document.getElementById('order-filters');
        const syncForm = document.getElementById('sync-form');
        const ordersList = document.getElementById('orders-list');
        const resultSummary = document.getElementById('result-summary');
        const prevButton = document.getElementById('prev-page');
        const nextButton = document.getElementById('next-page');
        const detailTarget = document.getElementById('order-detail');
        const detailBadge = document.getElementById('detail-badge');
        const loadingIndicator = document.getElementById('loading-indicator');
        const errorAlert = document.getElementById('error-alert');
        const resetFilters = document.getElementById('reset-filters');
        const statusTabs = document.getElementById('status-tabs');
        const qField = document.getElementById('q_field');
        const qInput = document.getElementById('q');
        const escrowBadge = document.getElementById('escrow-badge');
        const escrowStatus = document.getElementById('escrow-status');
        const escrowSummary = document.getElementById('escrow-summary');
        const escrowTarget = document.getElementById('escrow-detail');

        const ESCROW_SUMMARY_FIELDS = [
            ['escrow_amount', 'Escrow amount'],
            ['escrow_amount_after_adjustment', 'Escrow after adjustments'],
            ['buyer_total_amount', 'Buyer total amount'],
            ['coins', 'Coins (offset)'],
            ['commission_fee', 'Commission fee'],
            ['service_fee', 'Service fee'],
            ['seller_transaction_fee', 'Seller transaction fee'],
            ['actual_shipping_fee', 'Actual shipping fee'],
            ['shopee_shipping_rebate', 'Shopee shipping rebate'],
        ];

        let currentPage = 1;
        let lastPage = 1;

        function buildParams(page = 1) {
            const params = new URLSearchParams();
            const formData = new FormData(filtersForm);
            formData.forEach((value, key) => {
                if (value !== null && value !== '') {
                    params.append(key, value);
                }
            });
            // Prefer the current selection from filters form
            if (shopSelect && shopSelect.value) {
                params.set('shop_id', shopSelect.value);
            } else if (activeShopId !== null) {
                params.set('shop_id', activeShopId);
            }
            params.set('env', currentEnv);
            params.set('page', page);
            if (qField && qField.value) params.set('q_field', qField.value);
            if (qInput && qInput.value) params.set('q', qInput.value.trim());
            return params;
        }

        // Keep sync form hidden inputs aligned with filters
        function syncSyncForm() {
            if (!syncForm) return;
            const status = document.getElementById('status');
            const from = document.getElementById('from');
            const to = document.getElementById('to');
            const syncStatus = document.getElementById('sync-status');
            const syncFrom = document.getElementById('sync-from');
            const syncTo = document.getElementById('sync-to');
            if (syncStatus) syncStatus.value = status && status.value ? status.value : '';
            if (syncFrom) syncFrom.value = from && from.value ? from.value : '';
            if (syncTo) syncTo.value = to && to.value ? to.value : '';
            if (shopHiddenSync && shopSelect) {
                shopHiddenSync.value = shopSelect.value || '';
            }
        }

        ['status','from','to'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', syncSyncForm);
        });
        if (shopSelect) {
            shopSelect.addEventListener('change', () => {
                syncSyncForm();
                fetchOrders(1);
            });
        }
        function daysBetween(a, b) {
            try {
                const da = new Date(a);
                const db = new Date(b);
                const ms = Math.abs(db - da);
                return Math.floor(ms / (1000 * 60 * 60 * 24));
            } catch { return 0; }
        }
        function updateRangeNote() {
            const from = document.getElementById('from');
            const to = document.getElementById('to');
            const note = document.getElementById('range-note');
            if (!from || !to || !note) return;
            const d = daysBetween(from.value, to.value);
            note.style.display = d > 15 ? 'block' : 'none';
        }
        ['from','to'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', updateRangeNote);
        });
        updateRangeNote();
        syncSyncForm();

        async function fetchOrders(page = 1) {
            showLoading(true);
            hideError();
            const params = buildParams(page);
            const url = `${ordersApi}?${params.toString()}`;

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    throw new Error(`Request failed (${response.status})`);
                }
                const payload = await response.json();
                renderOrders(payload);
                currentPage = payload.meta.current_page;
                lastPage = payload.meta.last_page;
                updatePagination();
            } catch (error) {
                console.error(error);
                showError(error.message || 'Unable to load orders');
                ordersList.innerHTML = '<div class="subtle-text">Không tải được danh sách đơn hàng.</div>';
                resetEscrow();
            } finally {
                showLoading(false);
            }
        }

        function renderOrders(payload) {
            const orders = payload.data || [];
            if (payload && payload.status_counts) { try { updateTabCounts(payload.status_counts); } catch (_) {} }
            resultSummary.textContent = `Hiển thị ${orders.length} đơn (trang ${payload.meta.current_page} / ${payload.meta.last_page})`;

            if (!orders.length) {
                ordersList.innerHTML = '<div class="subtle-text">Không có đơn nào khớp bộ lọc.</div>';
                detailBadge.textContent = 'Select an order';
                detailTarget.textContent = 'Select an order to view details.';
                resetEscrow();
                return;
            }

            ordersList.innerHTML = orders.map(order => `
                <div class="order-card" data-order-sn="${order.order_sn}">
                    <div class="card-head">
                        <div class="buyer">
                            <span class="buyer-avatar">${(order.buyer_username || '?').toString().slice(0,1).toUpperCase()}</span>
                            <span>${escapeHtml(order.buyer_username || 'Người mua')}</span>
                        </div>
                        <div class="order-code">Mã đơn hàng ${escapeHtml(order.order_sn)}</div>
                    </div>
                    <div class="product">
                        ${order.first_item && order.first_item.image ? `<img class=\"thumb\" src=\"${escapeHtml(order.first_item.image)}\" alt=\"\">` : `<div class=\"thumb\"></div>`}
                        <div class="meta">
                            <div class="title">${escapeHtml(order.first_item?.item_name || 'Sản phẩm')}</div>
                            <div class="note">${escapeHtml(order.first_item?.model_name || '')} ${order.first_item?.quantity ? ('x' + order.first_item.quantity) : ''}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="title">${formatCurrency(order.total_amount, order.currency)}</div>
                        <div class="note">${escapeHtml(mapPayment(order.payment_method))}</div>
                    </div>
                    <div class="col">
                        <span class="status-pill">${escapeHtml(mapOrderStatus(order.order_status || '-'))}</span>
                        <div class="note">Cập nhật: ${formatDate(order.update_time)}</div>
                    </div>
                    <div class="col">
                        <div>${escapeHtml(order.shipping_type || '-')}</div>
                        <div>${escapeHtml(order.shipping_carrier || '-')}</div>
                        <div class="note">${escapeHtml(order.tracking_number || '')}</div>
                    </div>
                    <div class="col" style="align-items:flex-end;">
                        <a href="${orderDetailBase}/${encodeURIComponent(order.order_sn)}" class="action-link">Xem chi tiết</a>
                        <a href="#" class="action-link" title="Chưa triển khai" onclick="event.preventDefault()">Ghi chú</a>
                    </div>
                </div>
            `).join('');

            // Remove placeholders and empty nodes for missing data
            document.querySelectorAll('#orders-list .order-card').forEach(card => {
                card.querySelectorAll('.status-pill, .col div, .note').forEach(node => {
                    const t = (node.textContent || '').trim();
                    if (t === '-' || t === '') {
                        node.remove();
                    }
                });
                // Remove note lines like "Cập nhật:" without value
                card.querySelectorAll('.note').forEach(node => {
                    const t = (node.textContent || '').trim();
                    if (/^C.+?p\s*.+?:\s*$/i.test(t)) {
                        node.remove();
                    }
                });
            });
        }

        function updatePagination() {
            prevButton.disabled = currentPage <= 1;
            nextButton.disabled = currentPage >= lastPage;
        }

        function formatCurrency(amount, currency) {
            if (amount === null || amount === undefined) {
                return '';
            }
            try {
                const formatter = new Intl.NumberFormat(undefined, {
                    style: 'currency',
                    currency: currency || 'VND',
                    maximumFractionDigits: 0,
                });
                return formatter.format(amount);
            } catch (_error) {
                return `${amount} ${currency || ''}`.trim();
            }
        }

        function formatDate(value) {
            if (!value) return '';
            try {
                return new Date(value).toLocaleString();
            } catch (_error) {
                return value;
            }
        }
        function escapeHtml(value) {
            if (value === null || value === undefined) {
                return '';
            }

            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }
        // Map Shopee order status to Vietnamese labels for list view
        function mapOrderStatus(value) {
            if (!value) return '';
            const v = String(value).toUpperCase();
            switch (v) {
                case 'READY_TO_SHIP':
                    return 'Chờ lấy hàng';
                case 'TO_CONFIRM_RECEIVE':
                    return 'Chờ xác nhận';
                case 'COMPLETED':
                    return 'Hoàn thành';
                case 'CANCELLED':
                    return 'Đã hủy';
                case 'SHIPPED':
                    return 'Đã giao cho ĐVVC';
                default:
                    return value;
            }
        }
        function mapPayment(value) {
            if (!value) return '';
            const v = String(value).toLowerCase();
            if (v === 'cash on delivery' || v === 'cod') return 'Thanh toán khi nhận hàng';
            if (v === 'shopeepay linked bank account' || v === 'shopeepay/bank linked' || v === 'shopeepay bank') return 'ShopeePay/Ngân hàng liên kết';
            if (v === 'spaylater' || v === 's pay later') return 'SPayLater';
            return value;
        }

        function formatMetric(value) {
            if (value === null || value === undefined || value === '') {
                return '-';
            }

            const number = Number(value);
            if (Number.isFinite(number)) {
                return number.toLocaleString(undefined, { maximumFractionDigits: 2 });
            }

            return escapeHtml(value);
        }

        function resetEscrow() {
            escrowBadge.textContent = 'Select an order';
            escrowStatus.textContent = 'Select an order to load escrow detail.';
            escrowSummary.innerHTML = '';
            escrowTarget.textContent = 'Escrow response will appear here.';
        }

        function setEscrowLoading(orderSn) {
            escrowBadge.textContent = orderSn;
            escrowStatus.textContent = 'Loading escrow detail...';
            escrowSummary.innerHTML = '';
            escrowTarget.textContent = 'Loading escrow detail...';
        }

        function renderEscrow(escrow, requestId = null) {
            if (!escrow) {
                renderEscrowError('Escrow detail is not available for this order.');
                return;
            }

            escrowStatus.textContent = requestId
                ? 'Escrow fetched successfully (request ' + requestId + ').'
                : 'Escrow fetched successfully.';

            const orderIncome = escrow.order_income || {};
            const tiles = [];

            ESCROW_SUMMARY_FIELDS.forEach(([key, label]) => {
                if (orderIncome[key] !== undefined && orderIncome[key] !== null) {
                    tiles.push(
                        '<div class="metric-card"><span>' + escapeHtml(label) + '</span><strong>' + formatMetric(orderIncome[key]) + '</strong></div>'
                    );
                }
            });

            const returns = Array.isArray(escrow.return_order_sn_list) ? escrow.return_order_sn_list.filter(Boolean) : [];
            if (returns.length) {
                tiles.push(
                    '<div class="metric-card"><span>Return orders</span><strong>' + returns.map(escapeHtml).join('<br>') + '</strong></div>'
                );
            }

            escrowSummary.innerHTML = tiles.length
                ? tiles.join('')
                : '<div class="subtle-text">No summary metrics returned by Shopee.</div>';

            escrowTarget.textContent = JSON.stringify(escrow, null, 2);
        }

        function renderEscrowError(message) {
            escrowStatus.textContent = message;
            escrowSummary.innerHTML = '';
            escrowTarget.textContent = message;
        }

        async function loadEscrowDetail(orderSn) {
            if (!orderSn) {
                resetEscrow();
                return;
            }

            setEscrowLoading(orderSn);

            try {
                const escrowParams = new URLSearchParams();
                const sid = (shopField && shopField.value !== '') ? shopField.value : (activeShopId !== null ? activeShopId : '');
                if (sid) escrowParams.set('shop_id', sid);
                escrowParams.set('env', currentEnv);
                const response = await fetch(`${ordersApi}/${encodeURIComponent(orderSn)}/escrow?${escrowParams.toString()}`, { headers: { Accept: 'application/json' } });

                if (!response.ok) {
                    let errorMessage = 'Unable to load escrow detail (' + response.status + ')';
                    try {
                        const errorPayload = await response.json();
                        if (errorPayload && errorPayload.message) {
                            errorMessage = errorPayload.message;
                        }
                    } catch (_ignored) {
                        // ignore JSON parse failures
                    }
                    throw new Error(errorMessage);
                }

                const payload = await response.json();
                renderEscrow(payload.escrow, payload.request_id || null);
            } catch (error) {
                console.error(error);
                renderEscrowError(error.message || 'Failed to load escrow detail.');
            }
        }


        async function loadOrderDetail(orderSn) {
            if (!orderSn) return;
            detailBadge.textContent = orderSn;
            detailTarget.textContent = 'Loading detail...';

            try {
                const detailParams = new URLSearchParams();
                detailParams.set('include', 'payload');
                const sid2 = (shopField && shopField.value !== '') ? shopField.value : (activeShopId !== null ? activeShopId : '');
                if (sid2) detailParams.set('shop_id', sid2);
                detailParams.set('env', currentEnv);
                const response = await fetch(`${ordersApi}/${encodeURIComponent(orderSn)}?${detailParams.toString()}`, { headers: { Accept: 'application/json' } });

                if (!response.ok) {
                    throw new Error(`Unable to load detail (${response.status})`);
                }

                const payload = await response.json();
                detailTarget.textContent = JSON.stringify(payload.order, null, 2);
            } catch (error) {
                console.error(error);
                detailTarget.textContent = error.message || 'Failed to load order detail.';
            }
        }

        function showLoading(show) {
            loadingIndicator.style.display = show ? 'block' : 'none';
        }

        function showError(message) {
            const msg = (message && typeof message === 'string')
                ? message.replace('Unable to load orders', 'Không tải được danh sách đơn hàng.')
                : 'Không tải được danh sách đơn hàng.';
            errorAlert.textContent = msg;
            errorAlert.style.display = 'block';
        }

        function hideError() {
            errorAlert.style.display = 'none';
        }

        filtersForm.addEventListener('submit', event => {
            event.preventDefault();
            currentPage = 1;
            fetchOrders(currentPage);
        });

        resetFilters.addEventListener('click', () => {
            filtersForm.reset();
            if (shopField && activeShopId !== null) {
                shopField.value = activeShopId;
            }
            document.getElementById('from').value = '{{ $defaultFrom }}';
            document.getElementById('to').value = '{{ $defaultTo }}';
            document.getElementById('status').value = '';
            if (qField) qField.value = 'order_sn';
            if (qInput) qInput.value = '';
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            const allTab = document.querySelector('.tab-btn[data-status=""]');
            if (allTab) allTab.classList.add('active');
            document.getElementById('per_page').value = '20';
            currentPage = 1;
            fetchOrders(currentPage);
        });

        prevButton.addEventListener('click', () => {
            if (currentPage > 1) {
                fetchOrders(currentPage - 1);
            }
        });

        nextButton.addEventListener('click', () => {
            if (currentPage < lastPage) {
                fetchOrders(currentPage + 1);
            }
        });

        ordersList.addEventListener('click', event => {
            const linkEl = event.target.closest('a');
            if (linkEl) {
                return; // allow default for explicit links (e.g., Xem chi tiết)
            }
            const card = event.target.closest('[data-order-sn]');
            if (!card) return;
            const orderSn = card.getAttribute('data-order-sn');
            if (!orderSn) return;
            // Support Ctrl/Cmd open in new tab
            if (event.ctrlKey || event.metaKey) {
                window.open(`${orderDetailBase}/${encodeURIComponent(orderSn)}`, '_blank');
                return;
            }
            window.location.href = `${orderDetailBase}/${encodeURIComponent(orderSn)}`;
        });

        statusTabs.addEventListener('click', (e) => {
            const btn = e.target.closest('.tab-btn');
            if (!btn) return;
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const val = btn.getAttribute('data-status') || '';
            const statusInput = document.getElementById('status');
            if (statusInput) statusInput.value = val;
            currentPage = 1;
            fetchOrders(currentPage);
        });

        document.addEventListener('DOMContentLoaded', () => {
            resetEscrow();
            fetchOrders();
        });

        function highlightRow(row) {
            document.querySelectorAll('#orders-list [data-order-sn]').forEach(el => el.classList.remove('selected'));
            row.classList.add('selected');
        }

        function highlightCard(card){
            document.querySelectorAll('#orders-list [data-order-sn]').forEach(el => el.classList.remove('selected'));
            card.classList.add('selected');
        }

        // Runtime fixes for Vietnamese labels and garbled text
        function fixOrderHeaders() {
            const hdr = document.querySelector('.order-header');
            if (!hdr) return;
            const cells = hdr.querySelectorAll('div');
            if (cells.length >= 5) {
                cells[0].textContent = 'Sản phẩm';
                cells[1].textContent = 'Tổng đơn hàng';
                cells[2].textContent = 'Trạng thái';
                cells[3].textContent = 'Đơn vị vận chuyển';
                cells[4].textContent = 'Thao tác';
            }
        }

        function fixOrderListTexts() {
            // Empty state placeholder
            document.querySelectorAll('#orders-list .subtle-text').forEach(el => {
                if (el.textContent.includes('?') || el.textContent.trim() === '') {
                    el.textContent = 'Không có dữ liệu';
                }
            });

            // Each order card
            document.querySelectorAll('#orders-list .order-card').forEach(card => {
                // Buyer fallback label
                const buyerLabel = card.querySelector('.buyer span:last-child');
                if (buyerLabel && (buyerLabel.textContent.includes('?') || buyerLabel.textContent.trim() === '')) {
                    buyerLabel.textContent = 'Người mua';
                }

                // Order code prefix -> Mã đơn hàng
                const code = card.querySelector('.order-code');
                if (code) {
                    const txt = code.textContent || '';
                    const orderSnMatch = txt.match(/([A-Z0-9\-]+)\s*$/i);
                    const sn = orderSnMatch ? orderSnMatch[1] : txt;
                    code.textContent = 'Mã đơn hàng ' + sn;
                }

                // Product title fallback
                const title = card.querySelector('.product .title');
                if (title && title.textContent.includes('?')) {
                    title.textContent = 'Sản phẩm';
                }

                // Update time note label
                card.querySelectorAll('.note').forEach(node => {
                    const txt = (node.textContent || '').trim();
                    if (txt.includes('?') && txt.includes(':')) {
                        const tail = txt.split(':').slice(1).join(':').trim();
                        node.textContent = 'Cập nhật' + (tail ? ': ' + tail : ':');
                    }
                });

                // Link labels
                card.querySelectorAll('a.action-link').forEach(a => {
                    if (a.textContent.includes('ti') && a.textContent.includes('?')) {
                        a.textContent = 'Xem chi tiết';
                    }
                    if ((a.getAttribute('title') || '').includes('?')) {
                        a.setAttribute('title', 'Chưa triển khai');
                    }
                    if (a.textContent.includes('Ghi') && a.textContent.includes('?')) {
                        a.textContent = 'Ghi chú';
                    }
                });
            });
        }

        function updateTabCounts(counts) {
            const buttons = document.querySelectorAll('#status-tabs .tab-btn');
            buttons.forEach(btn => {
                const status = btn.getAttribute('data-status') || '';
                const val = (counts && Object.prototype.hasOwnProperty.call(counts, status)) ? counts[status] : null;
                let el = btn.querySelector('.count');
                if (!el) {
                    el = document.createElement('span');
                    el.className = 'count';
                    btn.appendChild(el);
                }
                if (val === null || typeof val === 'undefined') {
                    el.textContent = '';
                    el.style.display = 'none';
                } else {
                    el.textContent = `(${val})`;
                    el.style.display = '';
                }
            });
        }

        // Ensure headers are fixed on load
        document.addEventListener('DOMContentLoaded', () => {
            fixOrderHeaders();
        });

        // Wrap renderOrders to run fixes after render
        if (typeof renderOrders === 'function') {
            const __renderOrders = renderOrders;
            renderOrders = function(payload) {
                __renderOrders(payload);
                try { fixOrderHeaders(); fixOrderListTexts(); } catch (_) {}
            }
        }
</script>
@endpush
