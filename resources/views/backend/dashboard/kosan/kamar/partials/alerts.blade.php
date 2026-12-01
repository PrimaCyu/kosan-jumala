@php
  $flashes = [
    ['key' => 'success', 'class' => 'alert-success', 'icon' => 'bi-check-circle', 'msg' => session('success')],
    ['key' => 'warning', 'class' => 'alert-warning', 'icon' => 'bi-exclamation-circle', 'msg' => session('warning')],
    ['key' => 'error',   'class' => 'alert-danger',  'icon' => 'bi-exclamation-triangle', 'msg' => session('error') ?? session('failed')],
  ];
@endphp

@foreach($flashes as $flash)
  @if($flash['msg'])
    <div class="alert {{ $flash['class'] }} alert-dismissible fade show" role="alert">
      <i class="bi {{ $flash['icon'] }}"></i>
      <div class="flex-grow-1">{{ $flash['msg'] }}</div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  @endif
@endforeach

@if(isset($errors) && $errors->any())
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-octagon"></i>
    <div class="flex-grow-1">
      <strong>Periksa kembali isian formulir</strong>
      <ul class="mb-0 mt-1 ps-3 fs-8">
        @foreach($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
@endif
