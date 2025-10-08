@extends('layouts.admin')

@section('title', 'Shopee Diagnostics')

@push('styles')
<style>
.container { max-width: 960px; margin: 0 auto; padding: 24px; }
.card { background: #fff; border-radius: 8px; padding: 20px; margin-bottom: 24px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
.card h2 { margin-top: 0; }
.info { font-size: 14px; color: #555; }
.form-group { margin-bottom: 12px; }
label { display: block; font-weight: 600; margin-bottom: 4px; }
input[type="text"], input[type="number"], textarea, select { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
textarea { resize: vertical; }
.actions { display: flex; gap: 12px; flex-wrap: wrap; }
button { background: #2563eb; color: #fff; border: none; padding: 10px 16px; border-radius: 4px; cursor: pointer; }
button:disabled { background: #9ca3af; cursor: not-allowed; }
pre { background: #111827; color: #f9fafb; padding: 16px; border-radius: 6px; overflow-x: auto; white-space: pre-wrap; }
.alert { padding: 12px 16px; border-radius: 4px; margin-bottom: 16px; }
.alert.error { background: #fee2e2; color: #991b1b; }
.badge { display: inline-block; background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 999px; font-size: 12px; }
.btn { display: inline-block; background: #16a34a; color: #fff; padding: 8px 14px; border-radius: 4px; text-decoration: none; font-weight: 600; }
.btn:hover { background: #15803d; }
.note { font-size: 13px; color: #4b5563; margin-top: 4px; }
</style>
@endpush

@section('content')
<div class="container">
    @php $env = $currentEnv ?? (config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production')); @endphp
    <h1>Shopee API Diagnostics</h1>

    <div class="card">
        <h2>Environment</h2>
        <form method="GET" class="actions" action="{{ route('shopee.diagnostics') }}">
            <label>
                <span>Environment</span>
                <select name="env">
                    <option value="production" {{ $env === 'production' ? 'selected' : '' }}>Production</option>
                    <option value="sandbox" {{ $env === 'sandbox' ? 'selected' : '' }}>Sandbox</option>
                </select>
            </label>
            <button type="submit">Switch</button>
        </form>
        <p class="info">Current: <strong>{{ strtoupper($env) }}</strong>. Switching here only affects this page's requests.</p>
    </div>

    <div class="card">
        <h2>Shop selector</h2>
        <form method="POST" action="{{ route('admin.shopee.shops.switch') }}" class="actions">
            @csrf
            <select name="shop_id">
                @foreach($shops as $shop)
                    <option value="{{ $shop->shop_id }}" {{ (string)($activeShopId ?? '') === (string)$shop->shop_id ? 'selected' : '' }}>{{ $shop->name ?? ('Shop '. $shop->shop_id) }} ({{ $shop->shop_id }})</option>
                @endforeach
            </select>
            <button type="submit">Set active shop</button>
        </form>
    </div>

    <p class="info">Internal dashboard to verify Shopee connectivity. TODO: protect with authentication for production.</p>

    <div class="card">
        <h2>Configure Credentials ({{ strtoupper($env) }})</h2>
        <form method="POST">
            @csrf
            <input type="hidden" name="action" value="update-config">
            <input type="hidden" name="env" value="{{ $env }}">
            <div class="form-group">
                <label for="partner_id">Partner ID</label>
                <input type="text" id="partner_id" name="partner_id" value="{{ config('shopee.partner_id') }}" placeholder="e.g., 2000000">
            </div>
            <div class="form-group">
                <label for="partner_key">Partner Key</label>
                <input type="text" id="partner_key" name="partner_key" value="" placeholder="Enter to update; leave blank to keep current" autocomplete="off">
            </div>
            <div class="form-group">
                <label for="config_redirect_url">Redirect URL</label>
                <input type="text" id="config_redirect_url" name="redirect_url" value="{{ $redirectUrl }}" placeholder="https://yourapp.example.com/shopee/callback">
            </div>
            <button type="submit">Save configuration</button>
        </form>
        <p class="note">Partner key is stored encrypted in database and applied at runtime. .env values still work as fallback.</p>
    </div>

    <div class="card">
        <h2>Current Token Snapshot</h2>
        <p>Active shop: <strong>{{ $activeShopId ?? 'N/A' }}</strong></p>
        @if($latestToken)
            <p>Environment: <strong>{{ strtoupper($latestToken->environment ?? $env) }}</strong></p>
            <p>Shop ID: <strong>{{ $latestToken->shop_id ?? 'N/A' }}</strong></p>
            <p>Main Account ID: <strong>{{ $latestToken->main_account_id ?? 'N/A' }}</strong></p>
            <p>Authorization code: <strong>{{ $latestToken->authorization_code ?? 'N/A' }}</strong></p>
            <p>Access token expires at: <strong>{{ optional($latestToken->access_token_expires_at)->toDateTimeString() ?? 'N/A' }}</strong></p>
            <p>Refresh token expires at: <strong>{{ optional($latestToken->refresh_token_expires_at)->toDateTimeString() ?? 'N/A' }}</strong></p>
            <p>Last synchronized at: <strong>{{ optional($latestToken->last_synchronized_at)->toDateTimeString() ?? 'N/A' }}</strong></p>
        @else
            <p>No token stored yet. Complete the authorization flow first.</p>
        @endif
    </div>

    @if($error)
        <div class="alert error"><strong>Error:</strong> {{ $error }}</div>
    @endif

    @if($result)
        @php
            $prettyResult = $result;
            $commandOutput = null;
            if (is_array($prettyResult) && array_key_exists('output', $prettyResult)) {
                $commandOutput = $prettyResult['output'];
                unset($prettyResult['output']);
            }
        @endphp
        <div class="card">
            <h2>Latest Response <span class="badge">{{ $action ?? 'n/a' }}</span></h2>
            @if(is_array($result ?? null) && isset($result['authorization_link']))
                <p><a href="{{ $result['authorization_link'] }}" target="_blank" rel="noopener" class="btn">Open authorization link</a></p>
            @endif
            @if($commandOutput)
                <h3>Command Output</h3>
                <pre>{{ $commandOutput }}</pre>
            @endif
            <pre>{{ json_encode($prettyResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    @endif

    <div class="card">
        <h2>Generate Authorization Link</h2>
        <form method="POST">
            @csrf
            <input type="hidden" name="action" value="generate-auth-link">
            <input type="hidden" name="env" value="{{ $env }}">
            <div class="form-group">
                <label for="redirect_url">Redirect URL</label>
                <input type="text" id="redirect_url" name="redirect_url" value="{{ $inputs['redirect_url'] ?? $redirectUrl }}" placeholder="https://your-app.test/shopee/callback">
                <small>Defaults to `SHOPEE_REDIRECT_URL` from configuration.</small>
            </div>
            <button type="submit">Generate Link</button>
        </form>
    </div>

    <div class="card">
        <h2>Check Shop Info</h2>
        <form method="POST">
            @csrf
            <input type="hidden" name="action" value="shop-info">
            <input type="hidden" name="env" value="{{ $env }}">
            <button type="submit" {{ $latestToken ? '' : 'disabled' }}>Fetch Shop Profile</button>
        </form>
    </div>

    <div class="card">
        <h2>Fetch Orders (Raw API)</h2>
        <form method="POST">
            @csrf
            <input type="hidden" name="action" value="order-list">
            <input type="hidden" name="env" value="{{ $env }}">
            <div class="form-group">
                <label for="time_range_field">Time range field</label>
                <select id="time_range_field" name="time_range_field">
                    <option value="create_time" {{ (($inputs['time_range_field'] ?? 'update_time') === 'create_time') ? 'selected' : '' }}>create_time</option>
                    <option value="update_time" {{ (($inputs['time_range_field'] ?? 'update_time') === 'update_time') ? 'selected' : '' }}>update_time</option>
                </select>
            </div>
            <div class="form-group">
                <label for="time_from">Time from</label>
                <input type="date" id="time_from" name="time_from" value="{{ $inputs['time_from'] ?? '' }}" />
            </div>
            <div class="form-group">
                <label for="time_to">Time to</label>
                <input type="date" id="time_to" name="time_to" value="{{ $inputs['time_to'] ?? '' }}" />
                <small>Defaults to the last 14 days ending today.</small>
            </div>
            <div class="form-group">
                <label for="page_size">Page size</label>
                <input type="number" id="page_size" name="page_size" min="1" max="100" value="{{ $inputs['page_size'] ?? 20 }}">
            </div>
            <div class="form-group">
                <label for="cursor">Cursor</label>
                <input type="text" id="cursor" name="cursor" value="{{ $inputs['cursor'] ?? '' }}">
            </div>
            <div class="form-group">
                <label for="order_status">Order status</label>
                <select id="order_status" name="order_status">
                    <option value="">-- All statuses --</option>
                    @foreach(($orderStatuses ?? []) as $status)
                        <option value="{{ $status->value }}" {{ ($inputs['order_status'] ?? '') === $status->value ? 'selected' : '' }}>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="response_optional_fields">Optional fields</label>
                <input type="text" id="response_optional_fields" name="response_optional_fields" value="{{ $inputs['response_optional_fields'] ?? '' }}" placeholder="order_status">
            </div>
            <div class="form-group">
                <label for="logistics_channel_id">Logistics channel ID (optional)</label>
                <input type="number" id="logistics_channel_id" name="logistics_channel_id" value="{{ $inputs['logistics_channel_id'] ?? '' }}">
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="request_order_status_pending" value="1" {{ !empty($inputs['request_order_status_pending']) ? 'checked' : '' }}>
                    Include pending order statuses
                </label>
            </div>
            <button type="submit" {{ $latestToken ? '' : 'disabled' }}>Fetch order list</button>
        </form>
    </div>

    <div class="card">
        <h2>Sync Inventory to Database</h2>
        <p class="info">Runs <code>php artisan shopee:inventory-sync</code> to pull item list/base/extra/model data.</p>
        <form method="POST">
            @csrf
            <input type="hidden" name="action" value="sync-inventory">
            <input type="hidden" name="env" value="{{ $env }}">
            <div class="form-group">
                <label for="inventory_statuses">Item statuses (comma separated)</label>
                <input type="text" id="inventory_statuses" name="inventory_statuses" value="{{ $inputs['inventory_statuses'] ?? 'NORMAL' }}" placeholder="NORMAL,BANNED">
            </div>
            <div class="form-group">
                <label for="inventory_page_size">Page size</label>
                <input type="number" id="inventory_page_size" name="inventory_page_size" min="1" max="100" value="{{ $inputs['inventory_page_size'] ?? 50 }}">
            </div>
            <div class="form-group">
                <label for="inventory_offset">Offset</label>
                <input type="number" id="inventory_offset" name="inventory_offset" min="0" value="{{ $inputs['inventory_offset'] ?? 0 }}">
            </div>
            <div class="form-group">
                <label for="inventory_update_from">Update time from (optional)</label>
                <input type="date" id="inventory_update_from" name="inventory_update_from" value="{{ $inputs['inventory_update_from'] ?? '' }}">
            </div>
            <div class="form-group">
                <label for="inventory_update_to">Update time to (optional)</label>
                <input type="date" id="inventory_update_to" name="inventory_update_to" value="{{ $inputs['inventory_update_to'] ?? '' }}">
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="inventory_without_extra" value="1" {{ !empty($inputs['inventory_without_extra']) ? 'checked' : '' }}>
                    Skip extra metrics (sale/views/likes/rating)
                </label>
            </div>
            <button type="submit" {{ $latestToken ? '' : 'disabled' }}>Sync inventory</button>
        </form>
    </div>

    <div class="card">
        <h2>Sync Orders to Database</h2>
        <p class="info">Runs <code>php artisan shopee:fetch-orders</code> and stores the results locally.</p>
        <form method="POST">
            @csrf
            <input type="hidden" name="action" value="sync-orders">
            <input type="hidden" name="env" value="{{ $env }}">
            <div class="form-group">
                <label for="sync_time_range_field">Time range field</label>
                <select id="sync_time_range_field" name="sync_time_range_field">
                    <option value="create_time" {{ (($inputs['sync_time_range_field'] ?? 'update_time') === 'create_time') ? 'selected' : '' }}>create_time</option>
                    <option value="update_time" {{ (($inputs['sync_time_range_field'] ?? 'update_time') === 'update_time') ? 'selected' : '' }}>update_time</option>
                </select>
            </div>
            <div class="form-group">
                <label for="sync_time_from">Time from</label>
                <input type="date" id="sync_time_from" name="sync_time_from" value="{{ $inputs['sync_time_from'] ?? '' }}" />
            </div>
            <div class="form-group">
                <label for="sync_time_to">Time to</label>
                <input type="date" id="sync_time_to" name="sync_time_to" value="{{ $inputs['sync_time_to'] ?? '' }}" />
                <small>Defaults to the last 14 days ending today.</small>
            </div>
            <div class="form-group">
                <label for="sync_page_size">Page size (order list)</label>
                <input type="number" id="sync_page_size" name="sync_page_size" min="1" max="100" value="{{ $inputs['sync_page_size'] ?? 20 }}">
            </div>
            <div class="form-group">
                <label for="sync_detail_batch_size">Detail batch size (max 50)</label>
                <input type="number" id="sync_detail_batch_size" name="sync_detail_batch_size" min="1" max="50" value="{{ $inputs['sync_detail_batch_size'] ?? 50 }}">
            </div>
            <div class="form-group">
                <label for="sync_order_status">Order status (optional)</label>
                <select id="sync_order_status" name="sync_order_status">
                    <option value="">-- All statuses --</option>
                    @foreach(($orderStatuses ?? []) as $status)
                        <option value="{{ $status->value }}" {{ ($inputs['sync_order_status'] ?? '') === $status->value ? 'selected' : '' }}>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="sync_optional_fields">List optional fields (comma separated)</label>
                <input type="text" id="sync_optional_fields" name="sync_optional_fields" value="{{ $inputs['sync_optional_fields'] ?? '' }}" placeholder="order_status">
            </div>
            <div class="form-group">
                <label for="sync_detail_fields">Detail optional fields (comma separated)</label>
                <textarea id="sync_detail_fields" name="sync_detail_fields" rows="2" placeholder="buyer_user_id,buyer_username,recipient_address,item_list,package_list,payment_method,price_info">{{ $inputs['sync_detail_fields'] ?? '' }}</textarea>
                <p class="note">Leave blank to use the default fields requested by the CLI.</p>
            </div>
            <div class="form-group">
                <label for="sync_cursor">Cursor</label>
                <input type="text" id="sync_cursor" name="sync_cursor" value="{{ $inputs['sync_cursor'] ?? '' }}" placeholder="Optional: continue from previous run">
            </div>
            <div class="form-group">
                <label for="sync_logistics_channel_id">Logistics channel ID (optional)</label>
                <input type="number" id="sync_logistics_channel_id" name="sync_logistics_channel_id" value="{{ $inputs['sync_logistics_channel_id'] ?? '' }}">
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="sync_request_order_status_pending" value="1" {{ !empty($inputs['sync_request_order_status_pending']) ? 'checked' : '' }}>
                    Include pending order statuses
                </label>
            </div>
            <button type="submit" {{ $latestToken ? '' : 'disabled' }}>Sync and store orders</button>
        </form>
    </div>
</div>
@endsection
