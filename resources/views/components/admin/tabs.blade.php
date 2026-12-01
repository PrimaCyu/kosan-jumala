{{-- items: [['label' => 'Semua', 'href' => '...', 'active' => true, 'count' => 12 (opsional)], ...] --}}
@props(['items' => [], 'floating' => false])

@if($floating)
  <div class="jl-tabs-wrap">
    <nav {{ $attributes->class(['jl-tabs', 'jl-tabs-bar']) }} aria-label="Filter status">
      @foreach($items as $item)
        <a href="{{ $item['href'] }}" class="jl-tab {{ !empty($item['active']) ? 'active' : '' }}" @if(!empty($item['active'])) aria-current="page" @endif>
          {{ $item['label'] }}
          @if(isset($item['count']))<span class="jl-tab-count">{{ $item['count'] }}</span>@endif
        </a>
      @endforeach
    </nav>
  </div>
@else
  <nav {{ $attributes->class(['jl-tabs']) }} aria-label="Filter status">
    @foreach($items as $item)
      <a href="{{ $item['href'] }}" class="jl-tab {{ !empty($item['active']) ? 'active' : '' }}" @if(!empty($item['active'])) aria-current="page" @endif>
        {{ $item['label'] }}
        @if(isset($item['count']))<span class="jl-tab-count">{{ $item['count'] }}</span>@endif
      </a>
    @endforeach
  </nav>
@endif
