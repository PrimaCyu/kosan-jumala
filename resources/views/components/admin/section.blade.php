@props(['title' => null, 'description' => null, 'flush' => false, 'id' => null, 'icon' => null])

<section {{ $attributes->class(['jl-section']) }} @if($id) id="{{ $id }}" @endif>
  @if($title || isset($actions))
    <div class="jl-section-header">
      <div class="jl-section-heading">
        @if($icon)
          <i class="bi {{ $icon }} jl-section-icon" aria-hidden="true"></i>
        @endif
        <div class="min-w-0">
          @if($title)<h2 class="jl-section-title">{{ $title }}</h2>@endif
          @if($description)<p class="jl-section-desc">{{ $description }}</p>@endif
        </div>
      </div>
      @isset($actions)
        <div class="d-flex align-items-center gap-2">{{ $actions }}</div>
      @endisset
    </div>
  @endif

  <div class="{{ $flush ? 'jl-section-flush' : 'jl-section-body' }}">
    {{ $slot }}
  </div>

  @isset($footer)
    <div class="jl-section-footer">{{ $footer }}</div>
  @endisset
</section>
