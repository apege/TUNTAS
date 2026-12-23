@extends('layouts.admin-rt')

@section('header-title', 'Rekomendasi')
@section('search-action', route('admin-rt.laporan.index'))
@section('search-placeholder', 'Cari laporan atau lokasi...')

@section('admin-rt-content')
<div class="space-y-5 xl:space-y-6">

    <!-- Rule-Based Info Note -->
    <section class="flex items-center gap-2 text-xs text-[#52645B]">
        <svg class="w-4 h-4 text-[#245640] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v3m0 12v3m9-9h-3M6 12H3m15.364-6.364l-2.121 2.121M8.757 15.243l-2.121 2.121m12.728 0l-2.121-2.121M8.757 8.757L6.636 6.636" />
        </svg>
        <span>Rekomendasi berbasis aturan. Periksa data sebelum menentukan tindak lanjut.</span>
    </section>

    <!-- ================= 4 STAT CARDS ================= -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5" aria-label="Ringkasan Rekomendasi">
        <!-- Card 1: Kelompok Serupa -->
        <div class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-mint w-11 h-11 text-[#1B4332] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['kelompok_serupa'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Kelompok Serupa</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Perlu ditinjau sebelum penggabungan</p>
            </div>
        </div>

        <!-- Card 2: Laporan Terkait -->
        <div class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-blue w-11 h-11 text-[#1D4ED8] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['laporan_terkait'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Laporan Terkait</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Isi laporan tetap dipertahankan</p>
            </div>
        </div>

        <!-- Card 3: Titik Rawan -->
        <div class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-amber w-11 h-11 text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['titik_rawan'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Titik Rawan</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Lokasi dengan 2+ laporan / 60 hari</p>
            </div>
        </div>

        <!-- Card 4: Pola Berulang -->
        <div class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-emerald w-11 h-11 text-[#15803D] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['pola_berulang'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Pola Berulang</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Pernah ditangani, lalu muncul kembali</p>
            </div>
        </div>
    </section>

    <!-- ================= TWO COLUMN CONTENT (8 + 4) ================= -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">

        <!-- Left Panel (8 cols): Laporan yang Mungkin Serupa -->
        <div class="lg:col-span-8 clay-card-content p-5 sm:p-6 flex flex-col lg:h-0 lg:min-h-full">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1] mb-3 shrink-0">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Hindari Penanganan Berulang
                    </span>
                    <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                        Laporan yang Mungkin Serupa
                    </h3>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#E8F1EC] text-[#1B4332] text-xs font-extrabold shrink-0">
                    {{ $kelompokSerupa->count() }} kelompok
                </span>
            </div>

            @if ($kelompokSerupa->isNotEmpty())
                <div class="space-y-4 max-h-[380px] lg:max-h-none lg:flex-1 overflow-y-auto custom-scrollbar min-h-0 py-1 px-1 -mx-1 lg:pr-1.5">
                        @foreach ($kelompokSerupa as $group)
                            <div class="clay-item-card p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $group['kategori']?->warna_peta ?? '#2D6A4F' }}"></span>
                                        <span class="text-xs font-extrabold text-[#122A1E]">
                                            {{ $group['kategori']?->nama ?? 'Umum' }} • {{ $group['lokasi_label'] }}
                                        </span>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#FEF3C7] text-[#B45309] text-[10px] font-extrabold">
                                        {{ $group['reports']->count() }} laporan serupa
                                    </span>
                                </div>

                                <div class="space-y-2">
                                    @foreach ($group['reports'] as $lap)
                                        <div class="flex items-center justify-between gap-3 bg-[#F7F4ED] px-3 py-2 rounded-xl border border-white/80 text-xs">
                                            <div class="min-w-0">
                                                <span class="font-mono text-[10px] font-black text-[#245640] mr-1.5">{{ $lap->kode }}</span>
                                                <span class="font-bold text-[#142D21] truncate">{{ $lap->judul }}</span>
                                            </div>
                                            <span class="text-[10px] text-[#60776C] shrink-0">{{ $lap->pelapor?->nama ?? 'Warga' }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <form action="{{ route('admin-rt.rekomendasi.gabung') }}" method="POST" class="flex justify-end pt-1">
                                    @csrf
                                    <input type="hidden" name="judul" value="Penanganan {{ $group['kategori']?->nama ?? 'Masalah' }} - {{ $group['lokasi_label'] }}">
                                    @foreach ($group['reports'] as $lap)
                                        <input type="hidden" name="laporan_ids[]" value="{{ $lap->id }}">
                                    @endforeach
                                    <button type="submit" class="clay-btn-green px-4 py-2 text-xs font-bold text-white shadow-xs">
                                        Gabungkan ke 1 Kasus →
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <!-- Empty State (Matching Screenshot) -->
                    <div class="py-16 lg:flex-1 flex flex-col items-center justify-center text-center">
                        <div class="w-12 h-12 rounded-2xl bg-[#E8F1EB]/70 flex items-center justify-center text-[#15803D] mb-3.5 border border-white shadow-xs">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h4 class="text-sm sm:text-base font-extrabold text-[#142D21]">
                            Tidak ada kelompok serupa yang perlu ditinjau.
                        </h4>
                        <p class="text-xs text-[#6B8074] mt-1 max-w-md">
                            Laporan yang sudah berada dalam satu kasus tidak direkomendasikan ulang.
                        </p>
                    </div>
                @endif
        </div>

        <!-- Right Panel (4 cols): Apa yang dibandingkan? -->
        <div class="lg:col-span-4 clay-card-content p-5 sm:p-6 space-y-4">
            <div class="pb-3 border-b border-[#E3DDD1]">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    Transparan &amp; Dapat Ditinjau
                </span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                    Apa yang dibandingkan?
                </h3>
            </div>

            <div class="space-y-3">
                <div class="clay-item-card p-3.5 flex items-start gap-3">
                    <div class="clay-icon-mint w-9 h-9 text-[#1B4332] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-extrabold text-[#122A1E]">Kategori masalah</h4>
                        <p class="text-[11px] text-[#60776C] mt-0.5">Hanya laporan berkategori dan RT yang sama.</p>
                    </div>
                </div>

                <div class="clay-item-card p-3.5 flex items-start gap-3">
                    <div class="clay-icon-mint w-9 h-9 text-[#1B4332] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-extrabold text-[#122A1E]">Kedekatan lokasi</h4>
                        <p class="text-[11px] text-[#60776C] mt-0.5">Nama jalan, gang, dan blok yang dinormalisasi.</p>
                    </div>
                </div>

                <div class="clay-item-card p-3.5 flex items-start gap-3">
                    <div class="clay-icon-mint w-9 h-9 text-[#1B4332] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-extrabold text-[#122A1E]">Rentang waktu</h4>
                        <p class="text-[11px] text-[#60776C] mt-0.5">Selisih pengajuan maksimal 30 hari.</p>
                    </div>
                </div>

                <div class="clay-item-card p-3.5 flex items-start gap-3">
                    <div class="clay-icon-mint w-9 h-9 text-[#1B4332] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-extrabold text-[#122A1E]">Kemiripan uraian</h4>
                        <p class="text-[11px] text-[#60776C] mt-0.5">Kata-kata pada judul dan deskripsi laporan.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($titikRawan->isNotEmpty())
        <section class="clay-card-content p-5 sm:p-6">
            <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1] mb-4">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">60 Hari Terakhir</span>
                    <h3 class="text-base font-black text-[#122A1E]">Daftar Titik Rawan RT {{ $rtNomor }}</h3>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-[#FEF3C7] text-[#B45309] text-xs font-extrabold">{{ $titikRawan->count() }} lokasi</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($titikRawan as $titik)
                    <div class="clay-item-card p-3.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-xs font-extrabold text-[#122A1E] truncate">{{ $titik['lokasi'] }}</h4>
                            <span class="text-[11px] text-[#60776C]">{{ $titik['kategori'] }}</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#FFEDD5] text-[#C2410C] text-[10px] font-extrabold shrink-0">
                            {{ $titik['jumlah'] }} laporan
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
