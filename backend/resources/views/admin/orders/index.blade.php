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
        .split { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; }
        @media (max-width: 1024px) { .split { grid-template-columns: 1fr; } }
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
        </div>

        <div class="card">
            <h2>Filters</h2>
            <div class="alert" id="error-alert"></div>
            <div class="loading" id="loading-indicator">Loading orders...</div>
            <form id="order-filters" class="filters">
                <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}">{{ $status->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="from">From</label>
                    <input type="date" id="from" name="from" value="{{ $defaultFrom }}">
                </div>
                <div>
                    <label for="to">To</label>
                    <input type="date" id="to" name="to" value="{{ $defaultTo }}">
                </div>
                <div>
                    <label for="per_page">Per page</label>
                    <select id="per_page" name="per_page">
                        <option value="20" selected>20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div style="display:flex; gap:8px;">
                    <button type="submit" class="primary" style="flex:1;">Apply filters</button>
                    <button type="button" id="reset-filters" class="secondary" style="flex:1;">Reset</button>
                </div>
            </form>
        </div>

        <div class="split">
            <div class="card">
                <div class="toolbar">
                    <div class="summary" id="result-summary">Showing 0 orders</div>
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
                <table>
                    <thead>
                        <tr>
                            <th>Order SN</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Shipping</th>
                            <th>Updated</th>
                            <th>Buyer</th>
                            <th>Region</th>
                        </tr>
                    </thead>
                    <tbody id="orders-body">
                        <tr><td colspan="8">No data</td></tr>
                    </tbody>
                </table>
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
        const shopField = document.querySelector("input[name='shop_id']");

        if (shopField && activeShopId !== null) {
            shopField.value = activeShopId;
        }
        const filtersForm = document.getElementById('order-filters');
        const syncForm = document.getElementById('sync-form');
        const ordersBody = document.getElementById('orders-body');
        const resultSummary = document.getElementById('result-summary');
        const prevButton = document.getElementById('prev-page');
        const nextButton = document.getElementById('next-page');
        const detailTarget = document.getElementById('order-detail');
        const detailBadge = document.getElementById('detail-badge');
        const loadingIndicator = document.getElementById('loading-indicator');
        const errorAlert = document.getElementById('error-alert');
        const resetFilters = document.getElementById('reset-filters');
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
            if (shopField && shopField.value !== '') {
                params.set('shop_id', shopField.value);
            } else if (activeShopId !== null) {
                params.set('shop_id', activeShopId);
            }
            params.set('env', currentEnv);
            params.set('page', page);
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
        }

        ['status','from','to'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', syncSyncForm);
        });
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
                ordersBody.innerHTML = '<tr><td colspan="8">Failed to load orders.</td></tr>';
                resetEscrow();
            } finally {
                showLoading(false);
            }
        }

        function renderOrders(payload) {
            const orders = payload.data || [];
            resultSummary.textContent = `Showing ${orders.length} orders (page ${payload.meta.current_page} of ${payload.meta.last_page})`;

            if (!orders.length) {
                ordersBody.innerHTML = '<tr><td colspan="8">No orders match the filters.</td></tr>';
                detailBadge.textContent = 'Select an order';
                detailTarget.textContent = 'Select an order to view details.';
                resetEscrow();
                return;
            }

            ordersBody.innerHTML = orders.map(order => `
                <tr data-order-sn="${order.order_sn}">
                    <td><a href="${orderDetailBase}/${encodeURIComponent(order.order_sn)}" class="order-link">${order.order_sn}</a></td>
                    <td><span class="status-pill">${order.order_status || '-'}</span></td>
                    <td>${formatCurrency(order.total_amount, order.currency)}</td>
                    <td>${order.payment_method || '-'}</td>
                    <td>${order.shipping_carrier || '-'}</td>
                    <td>${formatDate(order.update_time)}</td>
                    <td>${order.buyer_username || '-'}</td>
                    <td>${order.region || '-'}</td>
                </tr>
            `).join('');
        }

        function updatePagination() {
            prevButton.disabled = currentPage <= 1;
            nextButton.disabled = currentPage >= lastPage;
        }

        function formatCurrency(amount, currency) {
            if (amount === null || amount === undefined) {
                return '-';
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
            if (!value) return '-';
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
            errorAlert.textContent = message;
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

        ordersBody.addEventListener('click', event => {
            const row = event.target.closest('tr[data-order-sn]');
            if (!row) {
                return;
            }
            highlightRow(row);
            const orderSn = row.getAttribute('data-order-sn');
            loadOrderDetail(orderSn);
            loadEscrowDetail(orderSn);
        });

        document.addEventListener('DOMContentLoaded', () => {
            resetEscrow();
            fetchOrders();
        });

        function highlightRow(row) {
            document.querySelectorAll('#orders-body tr').forEach(tr => tr.classList.remove('selected'));
            row.classList.add('selected');
        }
</script>
@endpush
