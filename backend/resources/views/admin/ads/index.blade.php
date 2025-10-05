@php use Carbon\CarbonImmutable; @endphp
@extends('layouts.admin')

@section('title', 'Shopee Ads Dashboard')

@push('styles')
<style>
:root {
            color-scheme: light dark;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        body { margin: 0; padding: 0; background: #f5f5f5; color: #111; }
        .page { max-width: 960px; margin: 0 auto; padding: 24px; }
        h1 { margin-bottom: 16px; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
        .metric-card { background: #f3f4f6; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; gap: 6px; }
        .metric-card span { font-size: 11px; text-transform: uppercase; color: #6b7280; letter-spacing: 0.05em; }
        .metric-card strong { font-size: 20px; color: #111827; }
        .actions { display: flex; justify-content: flex-start; gap: 12px; flex-wrap: wrap; }
        .actions form { display: flex; gap: 12px; align-items: center; }
        .actions form label { display: flex; gap: 8px; align-items: center; font-size: 13px; color: #4b5563; }
        .actions form input[type="text"], .actions form input[type="date"] {
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            font-size: 14px;
        }
        .actions form input[type="text"]:focus, .actions form input[type="date"]:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 1px #2563eb33;
        }
        button { padding: 10px 16px; border-radius: 8px; border: none; background: #2563eb; color: #fff; cursor: pointer; font-size: 14px; }
        button:hover { background: #1d4ed8; }
        select { padding: 10px 12px; border-radius: 8px; border: 1px solid #d1d5db; font-size: 14px; }
        select:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 1px #2563eb33; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        thead th { text-align: left; padding: 10px; font-size: 13px; color: #4b5563; border-bottom: 1px solid #e5e7eb; }
        tbody td { padding: 10px; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
        .status-banner { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .status-banner.success { background: #dcfce7; color: #166534; }
        .status-banner.error { background: #fee2e2; color: #991b1b; }
        .empty { font-size: 14px; color: #6b7280; }
</style>
@endpush

@section('content')
<div class="page">
        <h1>Shopee Ads Dashboard</h1>

        @if($status)
            <div class="status-banner {{ $status['success'] ? 'success' : 'error' }}">
                {{ $status['message'] }}
            </div>
        @endif

        <div class="card">
            <h2>Shop selector</h2>
            <form method="POST" action="{{ route('admin.shopee.shops.switch') }}" class="actions">
                @csrf
                <select name="shop_id">
                    @foreach($shops as $shop)
                        <option value="{{ $shop->shop_id }}" {{ $activeShopId === $shop->shop_id ? 'selected' : '' }}>
                            {{ $shop->name ?? 'Shop ' . $shop->shop_id }} ({{ $shop->shop_id }})
                        </option>
                    @endforeach
                </select>
                <button type="submit">Set active shop</button>
            </form>
            <p style="font-size:12px; color:#6b7280; margin-top:8px;">Authorize a new shop via Diagnostics &gt; Generate auth link. Once completed, the shop will appear here.</p>
        </div>

        <div class="card">
            <h2>Latest snapshot</h2>
            @if($latestBalance)
                <div class="metrics">
                    <div class="metric-card">
                        <span>Total balance</span>
                        <strong>{{ $latestBalance->total_balance ?? 'n/a' }}</strong>
                    </div>
                    <div class="metric-card">
                        <span>Data timestamp</span>
                        <strong>
                            @if($latestBalance->data_timestamp)
                                {{ CarbonImmutable::createFromTimestamp($latestBalance->data_timestamp)->toIso8601String() }}
                            @else
                                n/a
                            @endif
                        </strong>
                    </div>
                    <div class="metric-card">
                        <span>Fetched at</span>
                        <strong>{{ $latestBalance->fetched_at?->toIso8601String() ?? 'n/a' }}</strong>
                    </div>
                </div>
            @else
                <p class="empty">No ads balance snapshots stored yet. Sync to fetch the first snapshot.</p>
            @endif
            <div class="actions">
                <form method="POST" action="{{ route('admin.ads.sync') }}">
                    @csrf
                    <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                    <button type="submit">Sync balance now</button>
                </form>
            </div>
        </div>

        <div class="card">
            <h2>Recent snapshots</h2>
            @if($recentBalances->isEmpty())
                <p class="empty">No data available.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Total balance</th>
                            <th>Data timestamp</th>
                            <th>Fetched at</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentBalances as $entry)
                            <tr>
                                <td>{{ $entry->id }}</td>
                                <td>{{ $entry->total_balance ?? 'n/a' }}</td>
                                <td>
                                    @if($entry->data_timestamp)
                                        {{ CarbonImmutable::createFromTimestamp($entry->data_timestamp)->toIso8601String() }}
                                    @else
                                        n/a
                                    @endif
                                </td>
                                <td>{{ $entry->fetched_at?->toIso8601String() ?? 'n/a' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="card">
            <h2>Campaign list</h2>
            <div class="actions">
                <form method="POST" action="{{ route('admin.ads.sync') }}">
                    @csrf
                    <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                    <input type="hidden" name="target" value="campaigns">
                    <label>
                        <span>Ad type</span>
                        <select name="ad_type">
                            <option value="">All</option>
                            <option value="all">All (explicit)</option>
                            <option value="auto">Auto</option>
                            <option value="manual">Manual</option>
                        </select>
                    </label>
                    <button type="submit">Sync campaign list</button>
                </form>
                <form method="POST" action="{{ route('admin.ads.sync') }}">
                    @csrf
                    <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                    <input type="hidden" name="target" value="campaign-settings">
                    <label>
                        <span>Campaign IDs</span>
                        <input type="text" name="campaign_ids" placeholder="11111,22222">
                    </label>
                    <label>
                        <span>Info types</span>
                        <input type="text" name="info_types" value="1,2,3,4">
                    </label>
                    <button type="submit">Sync campaign settings</button>
                </form>
            </div>
            @if($campaigns->isEmpty())
                <p class="empty">No campaigns stored yet.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Campaign ID</th>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Type</th>
                            <th>Bidding</th>
                            <th>Placement</th>
                            <th>Budget</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Enhanced CPC</th>
                            <th>ROAS target</th>
                            <th>Last synced</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($campaigns as $campaign)
                            <tr>
                                <td>{{ $campaign->campaign_id }}</td>
                                <td>{{ $campaign->name ?? 'n/a' }}</td>
                                <td>{{ $campaign->status ?? 'n/a' }}</td>
                                <td>{{ $campaign->ad_type ?? 'n/a' }}</td>
                                <td>{{ $campaign->bidding_method ?? 'n/a' }}</td>
                                <td>{{ $campaign->placement ?? 'n/a' }}</td>
                                <td>{{ $campaign->budget !== null ? number_format((float) $campaign->budget, 2) : 'n/a' }}</td>
                                <td>{{ $campaign->start_time?->toDateString() ?? 'n/a' }}</td>
                                <td>{{ $campaign->end_time?->toDateString() ?? 'n/a' }}</td>
                                <td>{{ $campaign->enhanced_cpc === null ? 'n/a' : ($campaign->enhanced_cpc ? 'Yes' : 'No') }}</td>
                                <td>{{ $campaign->roas_target !== null ? number_format((float) $campaign->roas_target, 2) : 'n/a' }}</td>
                                <td>{{ $campaign->last_synced_at?->toIso8601String() ?? 'n/a' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="card">
            <h2>Daily performance</h2>
            <div class="actions">
                <form method="POST" action="{{ route('admin.ads.sync') }}">
                    @csrf
                    <input type="hidden" name="shop_id" value="{{ $activeShopId }}">
                    <input type="hidden" name="target" value="daily-performance">
                    <label>
                        <span>Start date</span>
                        <input type="date" name="start_date" value="{{ now()->subDays(14)->toDateString() }}">
                    </label>
                    <label>
                        <span>End date</span>
                        <input type="date" name="end_date" value="{{ now()->subDay()->toDateString() }}">
                    </label>
                    <button type="submit">Sync daily performance</button>
                </form>
            </div>
            @if($dailyPerformance->isEmpty())
                <p class="empty">No daily performance data stored yet.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Impressions</th>
                            <th>Clicks</th>
                            <th>CTR</th>
                            <th>Expense</th>
                            <th>Direct GMV</th>
                            <th>Broad GMV</th>
                            <th>Direct ROAS</th>
                            <th>Broad ROAS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dailyPerformance->sortByDesc('date') as $row)
                            <tr>
                                <td>{{ $row->date->toDateString() }}</td>
                                <td>{{ number_format($row->impression ?? 0) }}</td>
                                <td>{{ number_format($row->clicks ?? 0) }}</td>
                                <td>{{ $row->ctr !== null ? number_format((float) $row->ctr, 2) . '%' : 'n/a' }}</td>
                                <td>{{ $row->expense !== null ? number_format((float) $row->expense, 2) : 'n/a' }}</td>
                                <td>{{ $row->direct_gmv !== null ? number_format((float) $row->direct_gmv, 2) : 'n/a' }}</td>
                                <td>{{ $row->broad_gmv !== null ? number_format((float) $row->broad_gmv, 2) : 'n/a' }}</td>
                                <td>{{ $row->direct_roas !== null ? number_format((float) $row->direct_roas, 2) : 'n/a' }}</td>
                                <td>{{ $row->broad_roas !== null ? number_format((float) $row->broad_roas, 2) : 'n/a' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endsection
