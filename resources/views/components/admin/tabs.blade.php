{{-- items: [['label' => 'Semua', 'href' => '...', 'active' => true, 'count' => 12 (opsional)], ...] --}}
@props(['items' => []])

<nav {{ $attributes->class(['jl-tabs']) }} aria-label="Filter">
  @foreach($items as $item)
    <a href="{{ $item['href'] }}" class="jl-tab {{ !empty($item['active']) ? 'active' : '' }}" @if(!empty($item['active'])) aria-current="page" @endif>
      {{ $item['label'] }}
      @if(isset($item['count']))<span class="jl-tab-count">{{ $item['count'] }}</span>@endif
    </a>
  @endforeach
</nav>
