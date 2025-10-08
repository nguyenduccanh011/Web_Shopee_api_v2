@extends('layouts.admin')

@section('title', 'Shopee Items Dashboard')

@push('styles')
<style>
:root { color-scheme: light dark; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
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
tbody td { padding: 10px; border-bottom: 1px solid #f3f4f6; font-size: 14px; vertical-align: middle; }
tbody tr:hover { background: #f9fafb; }
.status-pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #e0f2fe; color: #0c4a6e; }
.toolbar { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; }
.pagination { display: flex; gap: 8px; }
.pagination button { width: auto; padding: 8px 12px; }
.summary { font-size: 13px; color: #4b5563; }
.thumb { width: 48px; height: 48px; border-radius: 8px; object-fit: cover; background: #f3f4f6; }
.alert { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 12px; display: none; }
.loading { font-size: 14px; color: #2563eb; display: none; }
</style>
@endpush

@section('content')
<div class="page">
    <h1>Shopee Items Dashboard</h1>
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
        <div class="loading" id="loading-indicator">Loading items...</div>
        <form id="item-filters" class="filters">
            <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
            <div>
                <label for="q">Từ khóa</label>
                <input id="q" name="q" placeholder="Tên hoặc SKU">
            </div>
            <div>
                <label for="status">Trạng thái</label>
                <select id="status" name="status">
                    <option value="">Tất cả</option>
                    <option value="NORMAL">NORMAL</option>
                    <option value="BANNED">BANNED</option>
                    <option value="DELETED">DELETED</option>
                    <option value="UNLIST">UNLIST</option>
                </select>
            </div>
            <div>
                <label for="from">Từ ngày</label>
                <input id="from" name="from" type="date" value="{{ $defaultFrom }}">
            </div>
            <div>
                <label for="to">Đến ngày</label>
                <input id="to" name="to" type="date" value="{{ $defaultTo }}">
            </div>
            <div>
                <label for="per_page">Per page</label>
                <select id="per_page" name="per_page">
                    <option>20</option>
                    <option>50</option>
                    <option>100</option>
                </select>
            </div>
            <div>
                <button type="submit" class="primary">Tìm kiếm</button>
            </div>
            <div>
                <button type="button" class="secondary" id="reset-filters">Reset</button>
            </div>
        </form>

        <div class="toolbar">
            <div class="summary" id="result-summary">0 sản phẩm</div>
            <div class="pagination" style="align-items:center; gap:12px;">
                <form method="POST" action="{{ route('admin.items.sync') }}" id="sync-form" style="display:inline-flex; gap:8px; align-items:center;">
                    @csrf
                    <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                    <input type="hidden" name="status" id="sync-status" value="">
                    <input type="hidden" name="from" id="sync-from" value="{{ $defaultFrom }}">
                    <input type="hidden" name="to" id="sync-to" value="{{ $defaultTo }}">
                    <label style="display:inline-flex; gap:6px; align-items:center; font-size:12px; color:#4b5563;">
                        <input type="checkbox" name="include_extra" id="sync-include-extra" checked>
                        Include extra metrics
                    </label>
                    <button type="submit">Sync inventory</button>
                </form>
                <button id="prev-page" disabled>Prev</button>
                <button id="next-page" disabled>Next</button>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Ảnh</th>
                    <th>Item</th>
                    <th>SKU</th>
                    <th>Trạng thái</th>
                    <th>Tồn kho</th>
                    <th>Giá</th>
                    <th>Cập nhật</th>
                </tr>
            </thead>
            <tbody id="items-body"></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
const itemsApi = "{{ $apiBaseUrl }}";
const currentEnv = "{{ config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production') }}";
const activeShopId = {{ $activeShopId ?? "null" }};
const shopField = document.querySelector("input[name='shop_id']");
if (shopField && activeShopId !== null) { shopField.value = activeShopId; }

const filtersForm = document.getElementById('item-filters');
const itemsBody = document.getElementById('items-body');
const syncForm = document.getElementById('sync-form');
const resultSummary = document.getElementById('result-summary');
const prevButton = document.getElementById('prev-page');
const nextButton = document.getElementById('next-page');
const loadingIndicator = document.getElementById('loading-indicator');
const errorAlert = document.getElementById('error-alert');
const resetFilters = document.getElementById('reset-filters');

let currentPage = 1;
let lastPage = 1;

function buildParams(page = 1) {
  const params = new URLSearchParams();
  const formData = new FormData(filtersForm);
  formData.forEach((value, key) => {
    if (value !== null && value !== '') params.append(key, value);
  });
  if (shopField && shopField.value !== '') params.set('shop_id', shopField.value);
  params.set('env', currentEnv);
  params.set('page', String(page));
  return params;
}

function setLoading(loading) {
  loadingIndicator.style.display = loading ? 'block' : 'none';
}

async function load(page = 1) {
  setLoading(true);
  errorAlert.style.display = 'none';
  try {
    const res = await fetch(itemsApi + '?' + buildParams(page).toString(), { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    render(data);
  } catch (e) {
    errorAlert.textContent = 'Không tải được dữ liệu: ' + (e?.message || e);
    errorAlert.style.display = 'block';
  } finally {
    setLoading(false);
  }
}

function render(resp) {
  const rows = [];
  (resp.data || []).forEach(item => {
    const img = item.image ? `<img class="thumb" src="${item.image}" alt="">` : '<div class="thumb"></div>';
    const price = formatPriceRange(item.price_min, item.price_max);
    const stock = item.stock_total != null ? item.stock_total : '';
    const status = item.item_status || '';
    const updated = item.updated_at ? new Date(item.updated_at).toLocaleString() : '';
    rows.push(`<tr>
      <td>${img}</td>
      <td><div><strong><a href="{{ url('/admin/items') }}/${encodeURIComponent(item.item_id)}">${escapeHtml(item.item_name || '')}</a></strong></div><div style="color:#6b7280; font-size:12px;">${item.item_id}</div></td>
      <td>${escapeHtml(item.item_sku || '')}</td>
      <td><span class="status-pill">${escapeHtml(status)}</span></td>
      <td>${stock}</td>
      <td>${price}</td>
      <td>${updated}</td>
    </tr>`);
  });
  itemsBody.innerHTML = rows.join('');

  currentPage = resp.meta?.current_page || 1;
  lastPage = resp.meta?.last_page || 1;
  prevButton.disabled = currentPage <= 1;
  nextButton.disabled = currentPage >= lastPage;
  const total = resp.meta?.total || rows.length;
  resultSummary.textContent = `${total} sản phẩm (page ${currentPage}/${lastPage})`;
}

function formatPriceRange(min, max) {
  if (min == null && max == null) return '';
  if (min == null) return `${max}`;
  if (max == null) return `${min}`;
  if (min === max) return `${min}`;
  return `${min} - ${max}`;
}

function escapeHtml(s) {
  return String(s).replace(/[&<>\"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;'}[c]));
}

filtersForm.addEventListener('submit', (e) => { e.preventDefault(); load(1); });
prevButton.addEventListener('click', () => { if (currentPage>1) load(currentPage-1); });
nextButton.addEventListener('click', () => { if (currentPage<lastPage) load(currentPage+1); });
resetFilters.addEventListener('click', () => {
  filtersForm.reset();
  document.getElementById('from').value = '{{ $defaultFrom }}';
  document.getElementById('to').value = '{{ $defaultTo }}';
  if (shopField && activeShopId !== null) shopField.value = activeShopId;
  load(1);
});

// Keep sync form inputs aligned with filters
function syncSyncForm() {
  if (!syncForm) return;
  const statusEl = document.getElementById('status');
  const fromEl = document.getElementById('from');
  const toEl = document.getElementById('to');
  const syncStatus = document.getElementById('sync-status');
  const syncFrom = document.getElementById('sync-from');
  const syncTo = document.getElementById('sync-to');
  if (syncStatus) syncStatus.value = statusEl && statusEl.value ? statusEl.value : '';
  if (syncFrom) syncFrom.value = fromEl && fromEl.value ? fromEl.value : '';
  if (syncTo) syncTo.value = toEl && toEl.value ? toEl.value : '';
}

['status','from','to'].forEach(id => { const el = document.getElementById(id); if (el) el.addEventListener('change', syncSyncForm); });
syncSyncForm();

// Initial load
load(1);
</script>
@endpush
