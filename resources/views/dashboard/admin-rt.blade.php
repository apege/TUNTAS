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
                    <span class="text-xs text-[#52645B] block -mt-1">Ruang Kerja Admin RT</span>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <span class="block text-xs font-bold text-[#142D21]">{{ $user->nama }}</span>
                    <span class="block text-[11px] text-[#60776C]">RT 01 / RW 05 • Kelurahan Sukamaju</span>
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
        <div class="mb-8">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#EAF2EC] text-[#245640] text-xs font-bold mb-2">
                <span>Peran: Admin RT</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#142D21]">Selamat datang, {{ $user->nama }}</h1>
            <p class="text-sm text-[#5B6D63] mt-1">Kelola dan verifikasi laporan lingkungan RT 01 sebelum dikoordinasikan menjadi kasus penanganan.</p>
        </div>

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="clay-card p-5">
                <span class="text-xs font-semibold text-[#5B6D63] uppercase tracking-wider block mb-1">Laporan Baru</span>
                <span class="text-3xl font-extrabold text-[#1B4332]">3</span>
                <span class="text-xs text-[#708579] block mt-1">Perlu verifikasi RT</span>
            </div>
            <div class="clay-card p-5">
                <span class="text-xs font-semibold text-[#5B6D63] uppercase tracking-wider block mb-1">Kasus Aktif</span>
                <span class="text-3xl font-extrabold text-[#2A6F4E]">5</span>
                <span class="text-xs text-[#708579] block mt-1">Dalam proses penanganan</span>
            </div>
            <div class="clay-card p-5">
                <span class="text-xs font-semibold text-[#5B6D63] uppercase tracking-wider block mb-1">Kasus Prioritas</span>
                <span class="text-3xl font-extrabold text-[#B45309]">2</span>
                <span class="text-xs text-[#708579] block mt-1">Butuh perhatian mendesak</span>
            </div>
            <div class="clay-card p-5">
                <span class="text-xs font-semibold text-[#5B6D63] uppercase tracking-wider block mb-1">Tuntas Minggu Ini</span>
                <span class="text-3xl font-extrabold text-[#15803D]">8</span>
                <span class="text-xs text-[#708579] block mt-1">Telah dikonfirmasi warga</span>
            </div>
        </div>

        <div class="clay-card p-6">
            <h2 class="text-lg font-bold text-[#142D21] mb-2">Alur Kerja TUNTAS Berdasarkan PRD</h2>
            <p class="text-sm text-[#5B6D63] leading-relaxed">
                Anda berhasil masuk menggunakan akun <strong>Admin RT</strong>. Menurut PRD TUNTAS, Admin RT bertugas memverifikasi laporan dari warga, menentukan prioritas, menggabungkan laporan duplikat menjadi satu kasus, dan menugaskan petugas lapangan.
            </p>
        </div>
    </main>
</div>
@endsection
