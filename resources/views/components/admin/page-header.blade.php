@props(['title', 'description' => null])

<div class="app-content-header">
  <div class="container-fluid">
    <div class="jl-page-header">
      <div class="jl-page-heading">
        <h1 class="jl-page-title">{{ $title }}</h1>
        @if($description)
          <p class="jl-page-desc">{{ $description }}</p>
        @endif
      </div>
      @isset($actions)
        <div class="jl-page-actions">{{ $actions }}</div>
      @endisset
    </div>
  </div>
</div>
