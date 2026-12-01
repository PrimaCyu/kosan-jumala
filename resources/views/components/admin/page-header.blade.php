@props(['title', 'description' => null, 'breadcrumbs' => null])

@php
  $resolvedCrumbs = $breadcrumbs;
  if ($resolvedCrumbs === null) {
    $resolvedCrumbs = [];
    if (!request()->routeIs('admin.dashboard')) {
      $resolvedCrumbs[] = ['label' => 'Dashboard', 'url' => route('admin.dashboard')];
      if (request()->routeIs('admin.kamar.create', 'admin.kamar.edit', 'admin.kamar.show')) {
        $resolvedCrumbs[] = ['label' => 'Kamar', 'url' => route('admin.kamar.index')];
      }
      $resolvedCrumbs[] = ['label' => $title, 'url' => null];
    } else {
      $resolvedCrumbs[] = ['label' => 'Dashboard', 'url' => null];
    }
  }
@endphp

<div class="app-content-header">
  <div class="container-fluid">
    <div class="jl-page-header">
      <div class="jl-page-heading">
        @if(!empty($resolvedCrumbs))
          <nav aria-label="Breadcrumb">
            <ol class="jl-breadcrumb">
              @foreach($resolvedCrumbs as $crumb)
                @if(!empty($crumb['url']) && !$loop->last)
                  <li><a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a></li>
                @else
                  <li aria-current="page">{{ $crumb['label'] }}</li>
                @endif
              @endforeach
            </ol>
          </nav>
        @endif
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
