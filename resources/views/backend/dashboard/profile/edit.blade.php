@extends('backend.dashboard.main')
@section('title', 'Pengaturan Akun')
@section('content')

<x-admin.page-header title="Pengaturan akun" description="Kelola informasi profil administrator dan perbarui kata sandi akun Anda.">
  <x-slot:actions>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-light">
      <i class="bi bi-arrow-left"></i> Dashboard
    </a>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <div class="row g-4">
      <div class="col-12 col-lg-6">
        <x-admin.section title="Informasi profil" icon="bi-person-badge" description="Identitas dan alamat email login." class="h-100 mb-0">
          <x-slot:actions>
            <span class="badge {{ $user->isSuperAdmin() ? 'badge-subtle-gold' : 'badge-subtle-primary' }}">
              {{ $user->isSuperAdmin() ? 'Super Admin' : 'Admin Operasional' }}
            </span>
          </x-slot:actions>

          <form action="{{ route('admin.profile.update') }}" method="POST">
            @csrf
            @method('PUT')

            <x-admin.field name="name" label="Nama lengkap admin" :required="true">
              <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $user->name) }}" required placeholder="Nama Administrator">
            </x-admin.field>

            <x-admin.field name="email" label="Alamat email" :required="true" help="Digunakan sebagai kredensial masuk ke panel administrasi.">
              <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $user->email) }}" required placeholder="admin@kosanjumala.com">
            </x-admin.field>

            <div class="jl-form-actions border-top pt-3 mt-2">
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2"></i> Simpan profil
              </button>
            </div>
          </form>
        </x-admin.section>
      </div>

      <div class="col-12 col-lg-6">
        <x-admin.section title="Ubah kata sandi" icon="bi-shield-lock" description="Gunakan kombinasi minimal 8 karakter untuk keamanan akun." class="h-100 mb-0">
          <form action="{{ route('admin.profile.password') }}" method="POST">
            @csrf
            @method('PUT')

            <x-admin.field name="current_password" label="Password saat ini" :required="true">
              <input type="password" name="current_password" id="current_password" class="form-control" required placeholder="Masukkan password lama">
            </x-admin.field>

            <div class="jl-form-grid mb-3">
              <div class="jl-field span-6">
                <label for="password" class="form-label">Password baru <span class="req" aria-hidden="true">*</span></label>
                <input type="password" name="password" id="password" class="form-control" required placeholder="Minimal 8 karakter">
              </div>
              <div class="jl-field span-6">
                <label for="password_confirmation" class="form-label">Konfirmasi password <span class="req" aria-hidden="true">*</span></label>
                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required placeholder="Ulangi password baru">
              </div>
            </div>

            <div class="jl-form-actions border-top pt-3">
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-key"></i> Perbarui password
              </button>
            </div>
          </form>
        </x-admin.section>
      </div>
    </div>
  </div>
</div>

@endsection
