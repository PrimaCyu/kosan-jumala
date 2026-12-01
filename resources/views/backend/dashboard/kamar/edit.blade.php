@extends('backend.dashboard.main')
@section('title', 'Edit Kamar: ' . $kamar->room)
@section('content')

<x-admin.page-header :title="'Edit ' . $kamar->room" description="Perbarui informasi kamar, harga sewa, foto galeri, fasilitas, maupun status publikasi.">
  <x-slot:actions>
    <a href="{{ route('admin.kamar.show', $kamar->id) }}" class="btn btn-light">
      <i class="bi bi-eye"></i> Lihat detail
    </a>
    <a href="{{ route('admin.kamar.index') }}" class="btn btn-light">
      <i class="bi bi-arrow-left"></i> Daftar kamar
    </a>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <form action="{{ route('admin.kamar.update', $kamar->id) }}" method="POST" enctype="multipart/form-data" data-submit-loading="Menyimpan...">
      @csrf
      @method('PUT')
      @include('backend.dashboard.kamar._form', ['kamar' => $kamar])
    </form>
  </div>
</div>

@endsection
