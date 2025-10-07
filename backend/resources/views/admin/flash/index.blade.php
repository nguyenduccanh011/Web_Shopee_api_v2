@extends('layouts.admin')

@section('title', 'Flash deals')

@push('styles')
<style>
    .section { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:16px; margin-bottom:20px; }
    .grid { display:grid; gap:12px; }
    .grid-2 { grid-template-columns: 1fr 1fr; }
    .table { width:100%; border-collapse: collapse; }
    .table th, .table td { border-top:1px solid #e5e7eb; padding:8px 10px; text-align:left; }
    .table th { background:#f9fafb; font-weight:600; }
    .controls { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .controls input, .controls select { padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; }
    .btn { display:inline-block; padding:8px 12px; background:#4f46e5; color:#fff; border:none; border-radius:8px; text-decoration:none; cursor:pointer; }
    .btn.secondary { background:#6b7280; }
    .pill { display:inline-block; padding:2px 8px; background:#eef2ff; color:#4338ca; border-radius:999px; font-size:12px; }
    .muted { color:#6b7280; font-size:12px; }
    .image { width:44px; height:44px; object-fit:cover; border-radius:8px; border:1px solid #e5e7eb; }
</style>
@endpush

@section('content')
    <div class="topbar-heading">
        <h1>Flash deals</h1>
        <div class="topbar-meta">Track flash-sale orders and promoted items</div>
    </div>

    <div class="grid grid-2">
        <div class="section">
            <h3 style="margin:0 0 10px 0;">Orders with flash sale items</h3>
            <form method="GET" action="{{ route('admin.flash.index') }}" class="controls">
                <input type="date" name="from" value="{{ $from }}" />
                <input type="date" name="to" value="{{ $to }}" />
                <select name="shop_id">
                    <option value="">All shops</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->shop_id }}" {{ (string)$activeShopId === (string)$shop->shop_id ? 'selected' : '' }}>
                            Shop {{ $shop->shop_id }} ({{ $shop->region ?? 'N/A' }})
                        </option>
                    @endforeach
                </select>
                <button class="btn" type="submit">Filter</button>
            </form>

            <table class="table" style="margin-top:12px;">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Updated</th>
                        <th>Total</th>
                        <th>Items</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td>
                                <div><strong>{{ $o->order_sn }}</strong> <span class="pill">{{ $o->order_status }}</span></div>
                                <div class="muted">{{ $o->payment_method }} · {{ $o->currency }}</div>
                            </td>
                            <td class="muted">{{ optional($o->updated_at)->toDateTimeString() }}</td>
                            <td>{{ $o->total_amount !== null ? number_format((float) $o->total_amount, 2) : '—' }}</td>
                            <td>
                                @foreach(($o->items ?? []) as $it)
                                    <div>- {{ $it->item_name }} ({{ $it->model_name }}), x{{ $it->model_quantity_purchased }} @ {{ $it->model_discounted_price !== null ? number_format((float)$it->model_discounted_price, 2) : '—' }}</div>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">No flash-sale orders in range.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top:8px;">{!! $orders->withQueryString()->links() !!}</div>
        </div>

        <div class="section">
            <h3 style="margin:0 0 10px 0;">Promoted items</h3>
            <form method="GET" action="{{ route('admin.flash.index') }}" class="controls">
                <input type="hidden" name="from" value="{{ $from }}" />
                <input type="hidden" name="to" value="{{ $to }}" />
                <select name="shop_id">
                    <option value="">All shops</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->shop_id }}" {{ (string)$activeShopId === (string)$shop->shop_id ? 'selected' : '' }}>
                            Shop {{ $shop->shop_id }} ({{ $shop->region ?? 'N/A' }})
                        </option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $q }}" placeholder="Search name/SKU" />
                <button class="btn" type="submit">Search</button>
            </form>

            <table class="table" style="margin-top:12px;">
                <thead>
                    <tr>
                        <th></th>
                        <th>Item</th>
                        <th>SKU</th>
                        <th>Promo models</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $it)
                        <tr>
                            <td style="width:56px;">
                                @if (!empty($it->images) && is_array($it->images))
                                    @php $img = is_string($it->images[0] ?? null) ? $it->images[0] : ($it->images[0]['image_url'] ?? null); @endphp
                                    @if ($img)
                                        <img class="image" src="{{ $img }}" alt="{{ $it->item_name }}" />
                                    @endif
                                @endif
                            </td>
                            <td><strong>{{ $it->item_name }}</strong><div class="muted">ID: {{ $it->item_id }}</div></td>
                            <td>{{ $it->item_sku }}</td>
                            <td><span class="pill">{{ $it->promotion_model_count }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">No promoted items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top:8px;">{!! $items->withQueryString()->links() !!}</div>
        </div>
    </div>

    <div class="section">
        <h3 style="margin:0 0 10px 0;">Shop Flash Sales (live API)</h3>
        <form method="GET" action="{{ route('admin.flash.index') }}" class="controls">
            <select name="shop_id">
                <option value="">All shops</option>
                @foreach($shops as $shop)
                    <option value="{{ $shop->shop_id }}" {{ (string)$activeShopId === (string)$shop->shop_id ? 'selected' : '' }}>
                        Shop {{ $shop->shop_id }} ({{ $shop->region ?? 'N/A' }})
                    </option>
                @endforeach
            </select>
            <label class="muted">Type</label>
            <select name="fs_type">
                <option value="0" {{ ($fsType ?? 0) == 0 ? 'selected' : '' }}>All</option>
                <option value="1" {{ ($fsType ?? 0) == 1 ? 'selected' : '' }}>Upcoming</option>
                <option value="2" {{ ($fsType ?? 0) == 2 ? 'selected' : '' }}>Ongoing</option>
                <option value="3" {{ ($fsType ?? 0) == 3 ? 'selected' : '' }}>Expired</option>
            </select>
            <input type="date" name="fs_from" value="{{ $fsFrom }}" />
            <input type="date" name="fs_to" value="{{ $fsTo }}" />
            <button class="btn" type="submit">Fetch</button>
        </form>

        @if(isset($flashSales['error']))
            <div class="muted" style="margin-top:8px; color:#b91c1c;">Error: {{ $flashSales['error'] }}</div>
        @else
            <table class="table" style="margin-top:12px;">
                <thead>
                    <tr>
                        <th>Sale</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Items</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($flashSales['sales'] ?? []) as $s)
                        <tr>
                            <td>
                                <div><strong>{{ $s['flash_sale_id'] }}</strong></div>
                                <div class="muted">Timeslot: {{ $s['timeslot_id'] }}</div>
                            </td>
                            <td class="muted">{{ date('Y-m-d H:i', $s['start_time']) }} → {{ date('Y-m-d H:i', $s['end_time']) }}</td>
                            <td>
                                <span class="pill">{{ $s['type'] == 1 ? 'upcoming' : ($s['type'] == 2 ? 'ongoing' : 'expired') }}</span>
                            </td>
                            <td>{{ $s['enabled_item_count'] }}/{{ $s['item_count'] }}</td>
                            <td>
                                <form method="GET" action="{{ route('admin.flash.index') }}">
                                    <input type="hidden" name="shop_id" value="{{ $activeShopId }}" />
                                    <input type="hidden" name="fs_type" value="{{ $fsType }}" />
                                    <input type="hidden" name="fs_from" value="{{ $fsFrom }}" />
                                    <input type="hidden" name="fs_to" value="{{ $fsTo }}" />
                                    <input type="hidden" name="fs_sale_id" value="{{ $s['flash_sale_id'] }}" />
                                    <button class="btn secondary" type="submit">View items</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No flash sales.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        @if(!empty($fsSaleId) && $flashSaleItems)
            <h4 style="margin-top:16px;">Items in flash sale {{ $fsSaleId }}</h4>
            <div class="muted">Total: {{ $flashSaleItems['total_count'] ?? 0 }}</div>
            <table class="table" style="margin-top:8px;">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Model</th>
                        <th>Prices</th>
                        <th>Stocks</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php $models = $flashSaleItems['models'] ?? []; @endphp
                    @foreach($models as $m)
                        <tr>
                            <td>
                                <div>ID: {{ $m['item_id'] ?? '' }}</div>
                            </td>
                            <td>
                                <div>{{ $m['model_name'] ?? '' }}</div>
                                <div class="muted">#{{ $m['model_id'] ?? '' }}</div>
                            </td>
                            <td>
                                <div class="muted">Original: {{ isset($m['original_price']) ? number_format((float)$m['original_price'], 2) : '—' }}</div>
                                <div>Promo: {{ isset($m['input_promotion_price']) ? number_format((float)$m['input_promotion_price'], 2) : '—' }}</div>
                            </td>
                            <td>
                                <div>Campaign: {{ $m['campaign_stock'] ?? '—' }}</div>
                                <div>Active: {{ $m['stock'] ?? '—' }}</div>
                            </td>
                            <td>
                                <span class="pill">{{ $m['status'] ?? '' }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
