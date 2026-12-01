@props(['icon' => 'bi-inbox', 'title', 'description' => null])

<div {{ $attributes->class(['jl-empty']) }}>
  <div class="jl-empty-icon"><i class="bi {{ $icon }}"></i></div>
  <h6>{{ $title }}</h6>
  @if($description)<p>{{ $description }}</p>@endif
  {{ $slot }}
</div>
