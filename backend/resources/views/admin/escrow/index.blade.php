@extends('layouts.admin')

@section('title', 'Escrow Payouts Dashboard')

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
        tbody tr:hover { background: #f9fafb; }
        .alert { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 12px; display: none; }
        .loading { font-size: 14px; color: #2563eb; display: none; }
        .metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-top: 12px; }
        .metric-card { background: #f3f4f6; border-radius: 8px; padding: 12px; display: flex; flex-direction: column; gap: 4px; }
        .metric-card span { font-size: 11px; text-transform: uppercase; color: #6b7280; letter-spacing: 0.05em; }
        .metric-card strong { font-size: 18px; color: #111827; }
        .subtle-text { font-size: 12px; color: #6b7280; }
</style>
@endpush

@section('content')
<div class="page">
        <h1>Shopee Escrow Payouts</h1>
        <div class="card">
            <h2>Shop selector</h2>
            <form method="POST" action="{{ route('admin.shopee.shops.switch') }}" style="display:flex; gap:12px; align-items:center;">
                @csrf
                <select name="shop_id" style="width:auto;">
                    @foreach($shops as $shop)
                        <option value="{{ $shop->shop_id }}" {{ $activeShopId === $shop->shop_id ? 'selected' : '' }}>{{ $shop->name ?? ('Shop ' . $shop->shop_id) }} ({{ $shop->shop_id }})</option>
                    @endforeach
                </select>
                <button type="submit" class="primary" style="width:auto;">Set active shop</button>
            </form>
        </div>

        <div class="card">
            <h2>Filters</h2>
            <div class="alert" id="error-alert"></div>
            <div class="loading" id="loading-indicator">Loading payouts...</div>
            <form id="filter-form" class="filters">
                <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                <div>
                    <label for="from">From</label>
                    <input type="date" id="from" name="from" value="{{ $defaultFrom }}">
                </div>
                <div>
                    <label for="to">To</label>
                    <input type="date" id="to" name="to" value="{{ $defaultTo }}">
                </div>
                <div>
                    <label for="page_size">Page size</label>
                    <select id="page_size" name="page_size">
                        <option value="20">20</option>
                        <option value="40" selected>40</option>
                        <option value="60">60</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div style="display:flex; gap:8px;">
                    <button type="submit" class="primary" style="flex:1;">Apply</button>
                    <button type="button" id="reset-btn" class="secondary" style="flex:1;">Reset</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Summary</h2>
            <div class="metrics-grid" id="metric-cards">
                <div class="metric-card">
                    <span>Total payout</span>
                    <strong id="total-payout">-</strong>
                </div>
                <div class="metric-card">
                    <span>Total orders</span>
                    <strong id="total-orders">-</strong>
                </div>
                <div class="metric-card">
                    <span>Shop ID</span>
                    <strong id="shop-id">-</strong>
                </div>
            </div>
            <p class="subtle-text" id="range-label"></p>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Orders</th>
                        <th>Total payout</th>
                    </tr>
                </thead>
                <tbody id="summary-body">
                    <tr><td colspan="3">No data.</td></tr>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Escrow entries</h2>
            <table>
                <thead>
                    <tr>
                        <th>Order SN</th>
                        <th>Payout amount</th>
                        <th>Release time</th>
                    </tr>
                </thead>
                <tbody id="entries-body">
                    <tr><td colspan="3">No data.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const payoutsApi = "{{ $apiBaseUrl }}";
        const activeShopId = {{ $activeShopId ?? "null" }};
        const shopField = document.querySelector("input[name='shop_id']");
        if (shopField && activeShopId !== null) {
            shopField.value = activeShopId;
        }
        const filterForm = document.getElementById('filter-form');
        const resetBtn = document.getElementById('reset-btn');
        const errorAlert = document.getElementById('error-alert');
        const loadingIndicator = document.getElementById('loading-indicator');
        const summaryBody = document.getElementById('summary-body');
        const entriesBody = document.getElementById('entries-body');
        const totalPayoutEl = document.getElementById('total-payout');
        const totalOrdersEl = document.getElementById('total-orders');
        const shopIdEl = document.getElementById('shop-id');
        const rangeLabel = document.getElementById('range-label');

        function buildParams() {
            const params = new URLSearchParams();
            const formData = new FormData(filterForm);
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
            return params;
        }

        async function fetchPayouts() {
            showError(null);
            showLoading(true);
            try {
                const params = buildParams();
                const response = await fetch(`${payoutsApi}?${params.toString()}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    throw new Error(`Request failed (${response.status})`);
                }
                const payload = await response.json();
                renderSummary(payload);
                renderEntries(payload);
            } catch (error) {
                console.error(error);
                showError(error.message || 'Unable to load payout data.');
                summaryBody.innerHTML = '<tr><td colspan="3">Failed to load summary.</td></tr>';
                entriesBody.innerHTML = '<tr><td colspan="3">Failed to load entries.</td></tr>';
                totalPayoutEl.textContent = '-';
                totalOrdersEl.textContent = '-';
                shopIdEl.textContent = '-';
                rangeLabel.textContent = '';
            } finally {
                showLoading(false);
            }
        }

        function renderSummary(payload) {
            const summary = payload.summary || [];
            if (!summary.length) {
                summaryBody.innerHTML = '<tr><td colspan="3">No summary available.</td></tr>';
            } else {
                summaryBody.innerHTML = summary.map(item => `
                    <tr>
                        <td>${escapeHtml(item.date)}</td>
                        <td>${formatNumber(item.order_count)}</td>
                        <td>${formatAmount(item.total_payout)}</td>
                    </tr>
                `).join('');
            }

            const totals = summary.reduce((acc, item) => {
                acc.orders += item.order_count || 0;
                acc.amount += item.total_payout || 0;
                return acc;
            }, { orders: 0, amount: 0 });

            totalPayoutEl.textContent = formatAmount(totals.amount);
            totalOrdersEl.textContent = formatNumber(totals.orders);
            shopIdEl.textContent = payload.meta?.shop_id ?? '-';
            rangeLabel.textContent = `Range: ${escapeHtml(payload.meta?.from ?? '')} → ${escapeHtml(payload.meta?.to ?? '')}`;
        }

        function renderEntries(payload) {
            const entries = payload.data || [];
            if (!entries.length) {
                entriesBody.innerHTML = '<tr><td colspan="3">No entries returned for the selected window.</td></tr>';
                return;
            }

            entriesBody.innerHTML = entries.map(entry => `
                <tr>
                    <td>${escapeHtml(entry.order_sn ?? '')}</td>
                    <td>${formatAmount(entry.payout_amount)}</td>
                    <td>${escapeHtml(entry.escrow_release_time ?? '')}</td>
                </tr>
            `).join('');
        }

        function formatAmount(value) {
            if (value === null || value === undefined) {
                return '-';
            }
            try {
                return new Intl.NumberFormat(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(value);
            } catch (_error) {
                return String(value);
            }
        }

        function formatNumber(value) {
            return new Intl.NumberFormat().format(value || 0);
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

        function showError(message) {
            if (!message) {
                errorAlert.style.display = 'none';
                return;
            }
            errorAlert.textContent = message;
            errorAlert.style.display = 'block';
        }

        function showLoading(show) {
            loadingIndicator.style.display = show ? 'block' : 'none';
        }

        filterForm.addEventListener('submit', event => {
            event.preventDefault();
            fetchPayouts();
        });

        resetBtn.addEventListener('click', () => {
            filterForm.reset();
            if (shopField && activeShopId !== null) {
                shopField.value = activeShopId;
            }
            document.getElementById('from').value = '{{ $defaultFrom }}';
            document.getElementById('to').value = '{{ $defaultTo }}';
            document.getElementById('page_size').value = '40';
            fetchPayouts();
        });

        document.addEventListener('DOMContentLoaded', () => {
            fetchPayouts();
        });
</script>
@endpush
