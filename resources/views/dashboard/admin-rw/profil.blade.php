@extends('layouts.admin-rw')

@section('header-title', 'Profil Saya')
@section('search-action', route('admin-rw.dashboard'))
@section('search-placeholder', 'Cari kasus atau laporan...')

@section('admin-rw-content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">

    <!-- Left Card: Ringkasan Akun -->
    <section class="clay-card-content p-5 sm:p-6 space-y-5">
        <div class="flex flex-col items-center text-center space-y-3">
            <form id="admin-rw-foto-form" action="{{ route('admin-rw.profil.foto') }}" method="POST" enctype="multipart/form-data" class="relative">
                @csrf
                @method('PUT')
                <button type="button"
                        id="btn-avatar-preview-trigger"
                        class="w-20 h-20 rounded-full bg-[#D8F3DC] text-[#1B4332] font-black text-2xl flex items-center justify-center shadow-inner border-2 border-white overflow-hidden cursor-pointer hover:scale-[1.03] transition-transform"
                        aria-label="Ubah foto profil"
                        title="Ubah foto profil">
                    <img id="preview-foto-img"
                         src="{{ $user->foto_profil_url ?? '' }}"
                         alt="{{ $user->nama }}"
                         class="w-full h-full object-cover {{ $user->foto_profil_url ? '' : 'hidden' }}">
                    <span id="preview-initials" class="{{ $user->foto_profil_url ? 'hidden' : '' }}">
                        {{ $initials }}
                    </span>
                </button>

                <button type="button"
                        id="btn-open-foto-modal"
                        class="clay-btn-green absolute -bottom-1 -right-1 w-8 h-8 rounded-full text-white border-2 border-[#FAF6F0] flex items-center justify-center shadow-md hover:scale-105 active:scale-95 transition-transform cursor-pointer"
                        aria-label="Edit foto profil"
                        title="Edit foto profil">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                    </svg>
                </button>

                <input type="file"
                       id="input-foto-profil"
                       name="foto_profil"
                       accept="image/jpeg,image/png,image/webp"
                       class="sr-only">
                <input type="hidden" name="hapus_foto_profil" id="input-hapus-foto" value="0">
            </form>
            @error('foto_profil')
                <p class="text-[11px] font-bold text-[#B91C1C]">{{ $message }}</p>
            @enderror
            <p id="foto-error-inline" class="hidden text-[11px] font-bold text-[#B91C1C]"></p>
            <div>
                <h3 class="text-base font-black text-[#122A1E]">{{ $user->nama }}</h3>
                <p class="text-xs text-[#60776C]">{{ $user->email }}</p>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-extrabold bg-[#E8F1EC] text-[#1B4332] mt-2">
                    Administrator RW {{ $rwNomor }} • {{ $kelurahan }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 pt-4 border-t border-[#E3DDD1]">
            <div class="clay-item-card p-3 text-center">
                <span class="block text-xl font-black text-[#122A1E]">{{ $totalKasusDikoordinasi ?? 0 }}</span>
                <span class="text-[11px] text-[#60776C]">Total Kasus RW</span>
            </div>
            <div class="clay-item-card p-3 text-center">
                <span class="block text-xl font-black text-[#15803D]">{{ $kasusSelesai ?? 0 }}</span>
                <span class="text-[11px] text-[#60776C]">Kasus Selesai</span>
            </div>
        </div>
    </section>

    <!-- Right Column: Edit Profil & Ganti Kata Sandi -->
    <div class="lg:col-span-2 space-y-5">
        <section class="clay-card-content p-5 sm:p-6">
            <h3 class="text-base font-black text-[#122A1E] pb-3 border-b border-[#E3DDD1] mb-4">Informasi Akun &amp; Kontak</h3>
            <form action="{{ route('admin-rw.profil.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">Nama Lengkap</label>
                        <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Nomor Telepon</label>
                    <input type="text" name="telepon" value="{{ old('telepon', $user->telepon) }}" class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Alamat</label>
                    <textarea name="alamat" rows="2" class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">{{ old('alamat', $user->alamat) }}</textarea>
                </div>

                <label class="flex items-center gap-2.5 text-xs font-bold text-[#142D21] cursor-pointer">
                    <input type="checkbox" name="notifikasi_aktif" value="1" {{ old('notifikasi_aktif', $user->notifikasi_aktif) ? 'checked' : '' }}>
                    <span>Aktifkan pemberitahuan laporan &amp; eskalasi kasus</span>
                </label>

                <div class="flex justify-end">
                    <button type="submit" class="clay-btn-green px-5 py-2.5 text-xs font-bold text-white shadow-sm">Simpan Perubahan</button>
                </div>
            </form>
        </section>

        <section class="clay-card-content p-5 sm:p-6">
            <h3 class="text-base font-black text-[#122A1E] pb-3 border-b border-[#E3DDD1] mb-4">Ubah Kata Sandi</h3>
            <form action="{{ route('admin-rw.profil.password') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">Kata Sandi Baru</label>
                        <input type="password" name="password" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="password_confirmation" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="clay-pill px-5 py-2.5 text-xs font-bold text-[#153425]">Perbarui Kata Sandi</button>
                </div>
            </form>
        </section>
    </div>
</div>

<x-foto-profil-modal :has-foto="(bool) $user->foto_profil_url" auto-submit-form-id="admin-rw-foto-form" />
@endsection
