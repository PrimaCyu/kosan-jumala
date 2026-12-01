@props(['label', 'value', 'description' => null, 'tone' => null, 'href' => null, 'icon' => null, 'progress' => null])

@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['jl-stat']) }}>
  <div class="jl-stat-top">
    <div class="jl-stat-label">{{ $label }}</div>
    @if($icon)
      <i class="bi {{ $icon }} jl-stat-icon" aria-hidden="true"></i>
    @endif
  </div>
  <div class="jl-stat-value">{{ $value }}</div>
  @if(!is_null($progress))
    <div class="jl-stat-bar" aria-hidden="true">
      <span style="width: {{ max(0, min(100, (float) $progress)) }}%"></span>
    </div>
  @endif
  @if($description)
    <div class="jl-stat-desc {{ $tone ? 'is-' . $tone : '' }}">{{ $description }}</div>
  @endif
</{{ $tag }}>
