@extends('layouts.app')

@section('content')
<div class="min-h-screen clay-bg">
    <!-- Topbar -->
    <header class="border-b border-[#E3DFD4] bg-[#FCFBF8]/80 backdrop-blur-md sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/95 border border-white shadow-xs p-1.5 flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/tuntas-icon.png') }}" alt="Logo TUNTAS" class="w-full h-full object-contain">
                </div>
                <div>
                    <span class="font-extrabold text-base text-[#122A1E]">TUNTAS</span>
                    <span class="text-xs text-[#52645B] block -mt-1">Ruang Kerja Petugas Lapangan</span>
                </div>
            </div>

            <div class="flex items-center gap-3 sm:gap-4">
                <form id="petugas-foto-form" action="{{ route('petugas.profil.foto') }}" method="POST" enctype="multipart/form-data" class="relative shrink-0">
                    @csrf
                    @method('PUT')
                    <button type="button"
                            id="btn-avatar-preview-trigger"
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#D8F3DC] text-[#1B4332] font-black text-xs flex items-center justify-center shadow-inner border-2 border-white overflow-hidden cursor-pointer hover:scale-[1.03] transition-transform"
                            aria-label="Ubah foto profil"
                            title="Ubah foto profil">
                        <img id="preview-foto-img"
                             src="{{ $user->foto_profil_url ?? '' }}"
                             alt="{{ $user->nama }}"
                             class="w-full h-full object-cover {{ $user->foto_profil_url ? '' : 'hidden' }}">
                        <span id="preview-initials" class="{{ $user->foto_profil_url ? 'hidden' : '' }}">
                            {{ $initials ?? 'PT' }}
                        </span>
                    </button>

                    <button type="button"
                            id="btn-open-foto-modal"
                            class="clay-btn-green absolute -bottom-1 -right-1 w-5 h-5 rounded-full text-white border border-[#FAF6F0] flex items-center justify-center shadow-sm hover:scale-105 active:scale-95 transition-transform cursor-pointer"
                            aria-label="Edit foto profil"
                            title="Edit foto profil">
                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.6">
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

                <div class="text-right hidden sm:block">
                    <span class="block text-xs font-bold text-[#142D21]">{{ $user->nama }}</span>
                    <span class="block text-[11px] text-[#60776C]">Petugas RW 05</span>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="clay-pill px-3.5 py-1.5 text-xs font-semibold text-[#8B2626] hover:text-red-700">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if (session('success'))
            <div class="mb-5 p-3.5 rounded-2xl bg-[#E8F5E9] border border-[#C8E6C9] text-xs font-bold text-[#1B4332]">
                {{ session('success') }}
            </div>
        @endif
        @error('foto_profil')
            <div class="mb-5 p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs font-bold text-[#9B1C1C]">
                {{ $message }}
            </div>
        @enderror
        <p id="foto-error-inline" class="hidden mb-5 p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs font-bold text-[#9B1C1C]"></p>

        <div class="mb-8">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#EAF2EC] text-[#245640] text-xs font-bold mb-2">
                <span>Peran: Petugas Lapangan</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#142D21]">Selamat bertugas, {{ $user->nama }}</h1>
            <p class="text-sm text-[#5B6D63] mt-1">Daftar penugasan penanganan masalah lingkungan di wilayah RW 05.</p>
        </div>

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
            <div class="clay-card p-5">
                <span class="text-xs font-semibold text-[#5B6D63] uppercase tracking-wider block mb-1">Tugas Hari Ini</span>
                <span class="text-3xl font-extrabold text-[#1B4332]">2</span>
                <span class="text-xs text-[#708579] block mt-1">Perlu ditindaklanjuti</span>
            </div>
            <div class="clay-card p-5">
                <span class="text-xs font-semibold text-[#5B6D63] uppercase tracking-wider block mb-1">Dalam Penanganan</span>
                <span class="text-3xl font-extrabold text-[#2A6F4E]">1</span>
                <span class="text-xs text-[#708579] block mt-1">Sedang berjalan</span>
            </div>
            <div class="clay-card p-5">
                <span class="text-xs font-semibold text-[#5B6D63] uppercase tracking-wider block mb-1">Pekerjaan Selesai</span>
                <span class="text-3xl font-extrabold text-[#15803D]">12</span>
                <span class="text-xs text-[#708579] block mt-1">Total bulan ini</span>
            </div>
        </div>

        <div class="clay-card p-6">
            <h2 class="text-lg font-bold text-[#142D21] mb-2">Alur Kerja Petugas Lapangan Berdasarkan PRD</h2>
            <p class="text-sm text-[#5B6D63] leading-relaxed">
                Anda berhasil masuk menggunakan akun <strong>Petugas Lapangan</strong>. Menurut PRD TUNTAS, petugas menerima instruksi dan lokasi penanganan, memperbarui status pengerjaan (investigasi, pengerjaan, selesai), serta mengunggah foto bukti penyelesaian sebelum diajukan untuk konfirmasi warga.
            </p>
        </div>
    </main>
</div>

<x-foto-profil-modal :has-foto="(bool) $user->foto_profil_url" auto-submit-form-id="petugas-foto-form" />
@endsection
