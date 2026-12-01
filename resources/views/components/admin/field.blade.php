{{-- Pembungkus field form: label, bantuan, dan pesan error validasi Laravel. Isi slot dengan input. --}}
@props(['name', 'label' => null, 'help' => null, 'required' => false, 'for' => null])

<div {{ $attributes->class(['jl-field']) }}>
  @if($label)
    <label for="{{ $for ?? $name }}" class="form-label">{{ $label }}@if($required)<span class="req" aria-hidden="true">*</span>@endif</label>
  @endif

  {{ $slot }}

  @error($name)
    <div class="invalid-feedback d-block">{{ $message }}</div>
  @enderror

  @if($help)
    <div class="form-text">{{ $help }}</div>
  @endif
</div>
