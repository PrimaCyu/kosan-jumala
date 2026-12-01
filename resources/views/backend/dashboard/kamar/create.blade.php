@extends('backend.dashboard.main')
@section('title', 'Tambah Kamar')
@section('content')

<x-admin.page-header title="Tambah kamar" description="Tambahkan unit kamar baru lengkap dengan tarif, foto, dan fasilitas.">
  <x-slot:actions>
    <a href="{{ route('admin.kamar.index') }}" class="btn btn-light">
      <i class="bi bi-arrow-left"></i> Daftar kamar
    </a>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <form action="{{ route('admin.kamar.store') }}" method="POST" enctype="multipart/form-data" data-submit-loading="Menyimpan...">
      @csrf
      @include('backend.dashboard.kamar._form')
    </form>
  </div>
</div>

@endsection
