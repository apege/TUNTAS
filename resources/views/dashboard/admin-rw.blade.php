@extends('layouts.admin-rw')

@section('header-title', 'Dashboard RW')
@section('search-action', route('admin-rw.dashboard'))
@section('search-placeholder', 'Cari kasus atau laporan...')

@push('styles')
<style>
    .hero-scenic-bg {
        background: linear-gradient(180deg, #DDF0E5 0%, #CDE5D7 100%);
    }

    .hero-scenic-img {
        -webkit-mask-image: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.85) 26%, #000 44%);
        mask-image: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.85) 26%, #000 44%);
    }

    @media (min-width: 768px) {
        .hero-scenic-img {
            -webkit-mask-image: none;
            mask-image: none;
        }
    }
</style>
@endpush

@section('admin-rw-content')
    <!-- ================= HERO BANNER ================= -->
    <section class="clay-hero-banner hero-scenic-bg p-5 sm:p-6 lg:p-7 pb-44 sm:pb-48 md:pb-7 md:min-h-[230px] lg:min-h-[250px] mb-5 xl:mb-6 relative overflow-hidden flex items-center">
        <img
            src="{{ asset('images/hero-village-clay.jpg') }}"
            alt="Suasana lingkungan RW {{ $rwNomor ?? '05' }}"
            loading="eager"
            decoding="async"
            class="hero-scenic-img absolute inset-x-0 bottom-0 h-56 sm:h-64 md:inset-0 md:h-full w-full object-cover object-[82%_bottom] md:object-[78%_68%] select-none pointer-events-none"
        >

        <div class="hidden md:block absolute inset-0 bg-gradient-to-r from-[#DCEFE4]/85 via-[#D5EBDD]/40 to-transparent pointer-events-none"></div>
        <div class="absolute inset-0 rounded-[32px] pointer-events-none z-20 shadow-[inset_2.5px_3px_6px_rgba(255,255,255,0.58),inset_-4px_-5px_10px_rgba(78,118,92,0.28)]"></div>

        <div class="w-full relative z-10">
            <div class="max-w-lg space-y-3 sm:space-y-3.5">
                <div class="inline-flex items-center max-w-full px-3 py-1 rounded-full bg-white/55 backdrop-blur-sm text-[10px] sm:text-[11px] font-bold text-[#142D21] border border-white/70 shadow-2xs">
                    <span class="truncate">{{ $tanggalHariIni }} • RW {{ $rwNomor ?? '05' }} / Kel. {{ $kelurahan ?? 'Sukamaju' }}</span>
                </div>

                <div class="space-y-1">
                    <h3 class="text-xl sm:text-2xl lg:text-3xl font-black text-[#122A1E] tracking-tight leading-tight">
                        Selamat datang, {{ $namaPanggilan }}
                    </h3>
                    <p class="text-xs sm:text-sm text-[#2D4739] leading-relaxed max-w-md font-medium">
                        Pantau koordinasi lintas RT, verifikasi laporan warga, dan kelola penugasan petugas lapangan di wilayah RW Anda.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-0.5">
                    <a href="{{ route('admin-rw.laporan.index') }}"
                       class="clay-btn-green inline-flex items-center gap-2 px-5 py-2.5 text-white font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all">
                        <span>Lihat Laporan Masuk</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                    <a href="{{ route('admin-rw.kasus.index') }}"
                       class="clay-pill inline-flex items-center gap-1.5 px-4 py-2.5 text-xs sm:text-sm font-bold text-[#153425] hover:text-[#245640]">
                        <span>Kelola Kasus</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= 4 STAT CARDS ================= -->
    <section class="grid grid-cols-2 lg:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5 mb-5 xl:mb-7" aria-label="Ringkasan RW">
        <!-- Card 1: Laporan Wilayah -->
        <div class="clay-card-stat p-3.5 sm:p-4 xl:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div class="clay-icon-mint w-10 h-10 xl:w-11 xl:h-11 text-[#1B4332] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                @if (($stats['laporan_baru'] ?? 0) > 0)
                    <span class="px-2 py-0.5 rounded-full bg-[#FEF3C7] text-[#B45309] text-[10px] font-extrabold">{{ $stats['laporan_baru'] }} baru</span>
                @endif
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl xl:text-4xl font-black text-[#142D21]">
                    {{ $stats['total_laporan'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Laporan Wilayah</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Total laporan seluruh RT</p>
            </div>
        </div>

        <!-- Card 2: Kasus Aktif -->
        <div class="clay-card-stat p-3.5 sm:p-4 xl:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div class="clay-icon-blue w-10 h-10 xl:w-11 xl:h-11 text-[#1D4ED8] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl xl:text-4xl font-black text-[#142D21]">
                    {{ $stats['kasus_aktif'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Kasus Aktif</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Sedang dalam penanganan</p>
            </div>
        </div>

        <!-- Card 3: Perlu Verifikasi RW -->
        <div class="clay-card-stat p-3.5 sm:p-4 xl:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div class="clay-icon-amber w-10 h-10 xl:w-11 xl:h-11 text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl xl:text-4xl font-black text-[#142D21]">
                    {{ $stats['perlu_verifikasi'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Perlu Perhatian RW</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Eskalasi &amp; konfirmasi kasus</p>
            </div>
        </div>

        <!-- Card 4: Kasus Selesai -->
        <div class="clay-card-stat p-3.5 sm:p-4 xl:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div class="clay-icon-emerald w-10 h-10 xl:w-11 xl:h-11 text-[#15803D] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl xl:text-4xl font-black text-[#142D21]">
                    {{ $stats['kasus_selesai'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Kasus Selesai</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Tuntas ditangani di RW {{ $rwNomor }}</p>
            </div>
        </div>
    </section>

    <!-- ================= TWO LARGE CONTENT PANELS ================= -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6 mb-5 xl:mb-6">

        <!-- Left Panel: Kasus Prioritas & Lintas RT -->
        <div class="clay-card-content p-5 sm:p-6 h-auto lg:h-[520px] xl:h-[540px] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1] shrink-0">
                <div class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Butuh Perhatian
                    </span>
                    <h3 class="text-[15px] sm:text-lg font-black text-[#122A1E] mt-0.5 leading-snug">
                        Kasus Prioritas &amp; Lintas RT
                    </h3>
                </div>
                <a href="{{ route('admin-rw.kasus.index') }}" class="clay-pill px-3 py-1.5 inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-bold text-[#1B4332] hover:text-[#245640] transition-colors whitespace-nowrap shrink-0">
                    <span>Lihat semua</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>

            @if ($kasusPrioritas->isNotEmpty())
                <div class="flex-1 lg:overflow-y-auto py-3 space-y-3 px-1 -mx-1 lg:pr-1.5 custom-scrollbar min-h-0">
                    @foreach ($kasusPrioritas as $kasus)
                        @php
                            $petugasAktif = $kasus->penugasans->last()?->petugas;
                        @endphp
                        <div class="clay-item-card p-3.5 sm:p-4 {{ $loop->index >= 2 ? 'hidden lg:block' : '' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[11px] font-black text-[#1E3A2B] font-mono tracking-tight bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70">
                                        {{ $kasus->kode }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $kasus->prioritas_badge['bg'] }} {{ $kasus->prioritas_badge['text'] }}">
                                        {{ $kasus->prioritas_label }}
                                    </span>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $kasus->status_badge['bg'] }} {{ $kasus->status_badge['text'] }}">
                                    <span>{{ $kasus->status_label }}</span>
                                </span>
                            </div>

                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#4E6457]">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $kasus->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                    <span>{{ $kasus->kategori?->nama ?? 'Umum' }}</span>
                                </span>
                                <span class="text-[10px] font-bold text-[#60776C]">{{ $kasus->reports_count }} laporan tergabung</span>
                            </div>

                            <h4 class="text-xs sm:text-sm font-extrabold text-[#122A1E] leading-snug">{{ $kasus->judul }}</h4>
                            <p class="text-xs text-[#52645B] mt-1 line-clamp-2 leading-relaxed">{{ $kasus->deskripsi }}</p>

                            <div class="flex items-center justify-between gap-2 mt-2.5 pt-2 border-t border-[#E3DDD1] text-[10px] sm:text-[11px] text-[#6A7F73]">
                                <span class="truncate">
                                    Petugas: <strong class="text-[#142D21]">{{ $petugasAktif?->nama ?? 'Belum ditugaskan' }}</strong>
                                </span>
                                <span class="shrink-0 font-medium whitespace-nowrap">{{ $kasus->created_at->locale('id')->diffForHumans() }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="flex-1 flex flex-col items-center justify-center py-8 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-[#E8F1EB]/60 flex items-center justify-center text-[#558269] mb-4 shadow-sm border border-white">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h4 class="font-extrabold text-sm sm:text-base text-[#153425]">
                        Tidak ada kasus prioritas yang memerlukan perhatian.
                    </h4>
                    <p class="text-xs text-[#6B8074] mt-1 max-w-xs">
                        Semua kasus lintas RT di RW {{ $rwNomor }} dalam kondisi terkendali.
                    </p>
                </div>
            @endif

            <div class="clay-sunken-note p-3 mt-2 flex items-start gap-2.5 text-xs text-[#52685C] shrink-0">
                <svg class="w-4 h-4 text-[#2D6A4F] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="leading-relaxed text-[11px] sm:text-xs">
                    Admin RW mengoordinasikan kasus lintas RT dan menugaskan petugas lapangan agar penanganan tepat sasaran.
                </p>
            </div>
        </div>

        <!-- Right Panel: Laporan Masuk Terbaru (Semua RT) -->
        <div class="clay-card-content p-5 sm:p-6 h-auto lg:h-[520px] xl:h-[540px] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1] shrink-0">
                <div class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Laporan Warga
                    </span>
                    <h3 class="text-[15px] sm:text-lg font-black text-[#122A1E] mt-0.5 leading-snug">
                        Laporan Masuk Terbaru
                    </h3>
                </div>
                <a href="{{ route('admin-rw.laporan.index') }}" class="clay-pill px-3 py-1.5 inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-bold text-[#1B4332] hover:text-[#245640] transition-colors whitespace-nowrap shrink-0">
                    <span>Semua laporan</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>

            @if ($laporanTerbaru->isNotEmpty())
                <div class="flex-1 lg:overflow-y-auto py-3 space-y-3 px-1 -mx-1 lg:pr-1.5 custom-scrollbar min-h-0">
                    @foreach ($laporanTerbaru as $lap)
                        <div class="clay-item-card p-3.5 sm:p-4 {{ $loop->index >= 2 ? 'hidden lg:block' : '' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[11px] font-black text-[#1E3A2B] font-mono tracking-tight bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70">
                                        {{ $lap->kode }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#E8F1EC] text-[#1B4332]">
                                        RT {{ $lap->wilayah?->nomor ?? '01' }}
                                    </span>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $lap->status_badge['bg'] }} {{ $lap->status_badge['text'] }}">
                                    <span>{{ $lap->status_label }}</span>
                                </span>
                            </div>

                            <div class="mb-1.5">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#4E6457]">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $lap->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                    <span>{{ $lap->kategori?->nama ?? 'Umum' }}</span>
                                </span>
                            </div>

                            <h4 class="text-xs sm:text-sm font-extrabold text-[#122A1E] leading-snug">{{ $lap->judul }}</h4>
                            <p class="text-xs text-[#52645B] mt-1 line-clamp-2 leading-relaxed">{{ $lap->uraian }}</p>

                            <div class="flex items-center justify-between gap-2 mt-2.5 pt-2 border-t border-[#E3DDD1] text-[10px] sm:text-[11px] text-[#6A7F73]">
                                <span class="truncate">Pelapor: <strong class="text-[#142D21]">{{ $lap->pelapor?->nama ?? 'Warga' }}</strong></span>
                                <span class="shrink-0 font-medium whitespace-nowrap">{{ $lap->created_at->locale('id')->diffForHumans() }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="flex-1 flex flex-col items-center justify-center py-8 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-[#E8F1EB]/60 flex items-center justify-center text-[#558269] mb-4 shadow-sm border border-white">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6"/>
                        </svg>
                    </div>
                    <h4 class="font-extrabold text-sm sm:text-base text-[#153425]">
                        Belum ada laporan masuk di wilayah RW {{ $rwNomor }}.
                    </h4>
                    <p class="text-xs text-[#6B8074] mt-1 max-w-xs">
                        Laporan warga dari seluruh RT akan tampil otomatis di sini.
                    </p>
                </div>
            @endif

            <div class="clay-sunken-note p-3 mt-2 flex items-start gap-2.5 text-xs text-[#52685C] shrink-0">
                <svg class="w-4 h-4 text-[#2D6A4F] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="leading-relaxed text-[11px] sm:text-xs">
                    Verifikasi laporan yang masuk dan gabungkan laporan serupa ke dalam satu kasus agar penanganan lebih efisien.
                </p>
            </div>
        </div>
    </section>

    <!-- ================= REKAPITULASI RT & RINGKASAN MASALAH (30 HARI) ================= -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6 mb-6">
        <!-- Rekapitulasi per RT -->
        <div class="clay-card-content p-5 sm:p-6 flex flex-col lg:h-0 lg:min-h-full">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1] mb-3 shrink-0">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Pantauan Wilayah</span>
                    <h3 class="text-[15px] sm:text-lg font-black text-[#122A1E] mt-0.5">Rekapitulasi per RT</h3>
                </div>
                <span class="neu-pill-tag px-2.5 py-1 text-[11px] font-extrabold text-[#1B4332]">{{ $jumlahRt }} RT Terdaftar</span>
            </div>

            <div class="space-y-2.5 max-h-[260px] lg:max-h-none lg:flex-1 overflow-y-auto custom-scrollbar min-h-0 py-1 px-1 -mx-1 lg:pr-1.5">
                @forelse ($rekapPerRt as $rt)
                    <a href="{{ route('admin-rw.laporan.index', ['rt' => $rt['id']]) }}"
                       class="clay-item-card p-3.5 flex items-center justify-between gap-3 hover:-translate-y-0.5 transition-transform">
                        <div class="flex items-center gap-3">
                            <div class="clay-icon-mint w-9 h-9 flex items-center justify-center font-black text-xs text-[#1B4332] shrink-0">
                                {{ $rt['nomor'] }}
                            </div>
                            <div>
                                <h4 class="text-xs sm:text-sm font-extrabold text-[#122A1E]">RT {{ $rt['nomor'] }} / RW {{ $rwNomor }}</h4>
                                <span class="text-[11px] text-[#60776C]">{{ $rt['total'] }} total laporan • {{ $rt['selesai'] }} selesai</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if ($rt['baru'] > 0)
                                <span class="px-2.5 py-1 rounded-full bg-[#FEF3C7] text-[#B45309] text-[10px] font-extrabold">
                                    {{ $rt['baru'] }} baru
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-[#DCFCE7] text-[#166534] text-[10px] font-extrabold">
                                    Terkendali
                                </span>
                            @endif
                        </div>
                    </a>
                @empty
                    <p class="text-xs text-[#6B8074] py-4 text-center">Belum ada data RT terdaftar.</p>
                @endforelse
            </div>
        </div>

        <!-- Ringkasan Masalah 30 Hari Terakhir -->
        <div class="clay-card-content p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1] mb-4">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">30 Hari Terakhir</span>
                    <h3 class="text-[15px] sm:text-lg font-black text-[#122A1E] mt-0.5">Ringkasan Masalah</h3>
                </div>
                <div class="text-right">
                    <span class="block text-xl font-black text-[#122A1E] leading-none">{{ $total30Hari }}</span>
                    <span class="text-[10px] text-[#60776C]">Total laporan</span>
                </div>
            </div>

            <div class="space-y-3.5">
                @foreach ($ringkasanKategori as $kat)
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-bold text-[#142D21] flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $kat['warna'] }}"></span>
                                <span>{{ $kat['nama'] }}</span>
                            </span>
                            <span class="font-extrabold text-[#122A1E]">{{ $kat['jumlah'] }}</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-[#E3DDD1] overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500"
                                 style="width: {{ max($kat['persen'], $kat['jumlah'] > 0 ? 8 : 0) }}%; background-color: {{ $kat['warna'] }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ================= BOTTOM MAP BANNER ================= -->
    <section class="clay-bottom-banner p-5 sm:p-6 mb-4 relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="clay-icon-mint w-12 h-12 text-[#1B4332] flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </div>
                <div>
                    <h4 class="font-extrabold text-sm sm:text-base text-[#122A1E]">
                        Pantau sebaran titik masalah se-RW {{ $rwNomor ?? '05' }}
                    </h4>
                    <p class="text-xs sm:text-sm text-[#4E6457] mt-0.5">
                        Identifikasi klaster laporan warga antar-RT melalui peta lingkungan interaktif.
                    </p>
                </div>
            </div>
            <div class="shrink-0">
                <a href="{{ route('admin-rw.peta.index') }}" class="clay-pill px-5 py-2.5 inline-flex items-center gap-2 text-xs font-bold text-[#153425] hover:text-[#245640] transition-transform">
                    <span>Buka peta RW</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>
@endsection
