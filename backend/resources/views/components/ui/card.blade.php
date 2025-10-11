@props([
    'title' => null,
])
<div {{ $attributes->merge(['class' => 'card']) }}>
  @if($title)
    <div class="toolbar" style="margin:0 0 8px 0; display:flex; align-items:center; justify-content:space-between;">
      <h2 style="margin:0; font-size:18px; color:#111827;">{{ $title }}</h2>
      {{ $actions ?? '' }}
    </div>
  @endif
  {{ $slot }}
</div>

