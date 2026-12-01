@props(['label', 'value', 'description' => null, 'tone' => null, 'href' => null])

@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['jl-stat']) }}>
  <div class="jl-stat-label">{{ $label }}</div>
  <div class="jl-stat-value">{{ $value }}</div>
  @if($description)
    <div class="jl-stat-desc {{ $tone ? 'is-' . $tone : '' }}">{{ $description }}</div>
  @endif
</{{ $tag }}>
