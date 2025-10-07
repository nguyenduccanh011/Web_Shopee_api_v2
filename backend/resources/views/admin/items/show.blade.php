@extends('layouts.admin')

@section('title', 'Product ' . ($item->item_name ?? $item->item_id))

@push('styles')
<style>
.page { max-width: 1200px; margin: 0 auto; padding: 24px; }
.card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 20px; }
.grid { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; }
.meta { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 8px; }
.meta div { font-size: 14px; }
.label { color: #6b7280; }
.value { font-weight: 600; }
.gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 8px; }
.gallery img { width: 100%; height: 100px; object-fit: cover; border-radius: 8px; background: #f3f4f6; }
table { width: 100%; border-collapse: collapse; }
thead th { text-align: left; padding: 10px; font-size: 13px; color: #4b5563; border-bottom: 1px solid #e5e7eb; }
tbody td { padding: 10px; border-bottom: 1px solid #f3f4f6; font-size: 14px; vertical-align: middle; }
.pill { display: inline-flex; padding: 2px 8px; border-radius: 999px; font-size: 12px; background: #eef2ff; color: #4338ca; }
.json { font-family: ui-monospace, SFMono-Regular, Consolas, "Liberation Mono", Menlo, monospace; font-size: 12px; white-space: pre-wrap; word-break: break-word; background: #f8fafc; padding: 12px; border-radius: 8px; }
.toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.btn { display: inline-block; padding: 8px 12px; border-radius: 6px; text-decoration: none; border: 1px solid #d1d5db; color: #111827; background: #fff; }
.btn.primary { background: #2563eb; color: #fff; border-color: #2563eb; }
</style>
@endpush

@section('content')
<div class="page">
    <div class="toolbar">
        <a href="{{ route('admin.items.index') }}" class="btn">← Back to list</a>
        <div style="display:flex; gap:8px; align-items:center;">
            <a href="{{ route('api.items.show', ['item_id' => $item->item_id]) }}?include=payload" class="btn">View API JSON</a>
            <div class="label">Item ID: {{ $item->item_id }}</div>
        </div>
    </div>

    <div class="card">
        <div class="grid">
            <div>
                <h2 style="margin-top:0">{{ $item->item_name }}</h2>
                <div class="meta">
                    <div><span class="label">SKU:</span> <span class="value">{{ $item->item_sku ?: '—' }}</span></div>
                    <div><span class="label">Status:</span> <span class="pill">{{ $item->item_status ?: '—' }}</span></div>
                    <div><span class="label">Price:</span> <span class="value">{{ $priceMin === $priceMax ? ($priceMin ?? '—') : ($priceMin . ' - ' . $priceMax) }}</span></div>
                    <div><span class="label">Stock total:</span> <span class="value">{{ $stockTotal ?? '—' }}</span></div>
                    <div><span class="label">Updated:</span> <span class="value">{{ optional($item->item_updated_at ?? $item->updated_at)->toDateTimeString() }}</span></div>
                    <div><span class="label">Has model:</span> <span class="value">{{ $item->has_model ? 'Yes' : 'No' }}</span></div>
                </div>
                <h3>Images</h3>
                <div class="gallery">
                    @forelse(($images ?? []) as $img)
                        @php($url = is_string($img) ? $img : (is_array($img) ? ($img['image_url'] ?? ($img['url'] ?? null)) : null))
                        @if($url)
                            <img src="{{ $url }}" alt="">
                        @endif
                    @empty
                        <div style="color:#6b7280;">No images</div>
                    @endforelse
                </div>
            </div>
            <div>
                <h3>Logistics</h3>
                <div class="json">{{ json_encode($item->logistic_info, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</div>
                <h3>Attributes</h3>
                <div class="json">{{ json_encode($item->attributes, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</div>
                <h3>Tier variation</h3>
                <div class="json">{{ json_encode($item->tier_variation, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0">Models</h2>
        @if($models->isEmpty())
            <div style="color:#6b7280;">No models</div>
        @else
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>SKU</th>
                    <th>Status</th>
                    <th>Price</th>
                    <th>Stock</th>
                </tr>
            </thead>
            <tbody>
                @foreach($models as $m)
                    @php(
                        $prices = collect(($m->price_info ?? []))->flatMap(fn($e) => [
                            is_array($e) && isset($e['current_price']) ? (float)$e['current_price'] : null,
                            is_array($e) && isset($e['original_price']) ? (float)$e['original_price'] : null,
                            is_array($e) && isset($e['price']) ? (float)$e['price'] : null,
                        ])->filter()->values()
                    )
                    @php($minP = $prices->min())
                    @php($maxP = $prices->max())
                    @php(
                        $stock = collect(($m->stock_info ?? []))->map(function($e){
                            if (!is_array($e)) return 0;
                            foreach (['available_stock','normal_stock','stock'] as $k) { if (isset($e[$k]) && is_numeric($e[$k])) return (int)$e[$k]; }
                            return 0;
                        })->sum()
                    )
                    <tr>
                        <td>{{ $m->model_id }}</td>
                        <td>{{ $m->model_name }}</td>
                        <td>{{ $m->model_sku }}</td>
                        <td><span class="pill">{{ $m->model_status }}</span></td>
                        <td>{{ $minP === $maxP ? ($minP ?? '—') : ($minP . ' - ' . $maxP) }}</td>
                        <td>{{ $stock ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

    <div class="card">
        <h2 style="margin-top:0">Raw payloads</h2>
        <h3>Base info</h3>
        <div class="json">{{ json_encode($item->base_payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</div>
        <h3>Extra info</h3>
        <div class="json">{{ json_encode($item->extra_payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</div>
        <h3>Price info (raw)</h3>
        <div class="json">{{ json_encode($item->price_info, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</div>
        <h3>Stock info (raw)</h3>
        <div class="json">{{ json_encode($item->stock_info, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</div>
    </div>
</div>
@endsection
