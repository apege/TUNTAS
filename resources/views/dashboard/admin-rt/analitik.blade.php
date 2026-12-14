@extends('layouts.admin-rt')

@section('header-title', 'Analitik')
@section('search-action', route('admin-rt.laporan.index'))
@section('search-placeholder', 'Cari laporan atau lokasi...')

@section('admin-rt-content')
<div class="space-y-5 xl:space-y-6">

    <!-- Subheader & Controls (Period Selector + Unduh CSV) -->
    <section class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                TUNTAS • RT {{ $rtNomor }} / RW {{ $rwNomor }}
            </span>
            <h3 class="text-xl sm:text-2xl font-black text-[#1B4332] tracking-tight mt-0.5">
                Analitik Lingkungan
            </h3>
            <p class="text-xs sm:text-sm text-[#4E6457] mt-0.5">
                Evaluasi laporan dan penanganan masalah untuk lingkungan yang lebih baik.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @php
                $periodeOptions = [
                    '7' => '7 hari terakhir',
                    '30' => '30 hari terakhir',
                    '90' => '90 hari terakhir',
                    'semua' => 'Semua waktu',
                ];
            @endphp
            <div class="relative">
                <button type="button"
                        onclick="toggleClayFilter('analitik-periode-menu', event)"
                        class="clay-select-trigger px-3.5 py-2 flex items-center gap-2 text-xs font-bold text-[#142D21]">
                    <span>{{ $periodeOptions[$periode] ?? '30 hari terakhir' }}</span>
                    <svg id="analitik-periode-chevron" class="w-3.5 h-3.5 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div id="analitik-periode-menu"
                     data-clay-dropdown
                     data-clay-chevron="analitik-periode-chevron"
                     class="clay-dropdown-panel hidden absolute left-0 sm:left-auto sm:right-0 mt-2 w-48 max-w-[calc(100vw-1.5rem)] p-2 z-[1050] space-y-1">
                    @foreach ($periodeOptions as $pKey => $pLabel)
                        <a href="{{ route('admin-rt.analitik.index', ['periode' => $pKey]) }}"
                           class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] {{ $periode === (string) $pKey ? 'is-selected' : '' }}">
                            <span>{{ $pLabel }}</span>
                            @if ($periode === (string) $pKey)
                                <span class="text-[#1B4332]">✓</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>

            <a href="{{ route('admin-rt.analitik.export', ['periode' => $periode]) }}"
               class="clay-btn-green px-4 py-2 text-xs font-bold text-white inline-flex items-center gap-2 shadow-sm">
                <span>Unduh CSV</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>
    </section>

    <!-- ================= 4 STAT CARDS ================= -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5" aria-label="Ringkasan Analitik">
        <!-- Card 1: Laporan Diterima -->
        <div class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-mint w-11 h-11 text-[#1B4332] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['diterima'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Laporan Diterima</h4>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">{{ $periodLabel }}</p>
            </div>
        </div>

        <!-- Card 2: Laporan Selesai -->
        <div class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-blue w-11 h-11 text-[#1D4ED8] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['selesai'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Laporan Selesai</h4>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Dari laporan pada periode terpilih</p>
            </div>
        </div>

        <!-- Card 3: Belum Selesai -->
        <div class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-amber w-11 h-11 text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['belum_selesai'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Belum Selesai</h4>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Masih memerlukan tindak lanjut</p>
            </div>
        </div>

        <!-- Card 4: Tingkat Penyelesaian -->
        <div class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-emerald w-11 h-11 text-[#15803D] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['tingkat_penyelesaian'] ?? 0 }}%
                </span>
            </div>
            <div class="mt-3.5">
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Tingkat Penyelesaian</h4>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Laporan selesai / laporan diterima</p>
            </div>
        </div>
    </section>

    <!-- ================= TWO CONTENT PANELS ================= -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">

        <!-- Left Panel (7 cols): Tren Laporan Masuk -->
        <div class="lg:col-span-7 clay-card-content p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1]">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Perkembangan Laporan
                    </span>
                    <h4 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                        Tren Laporan Masuk
                    </h4>
                </div>
                <span class="text-xs font-semibold text-[#60776C]">{{ $periodLabel }}</span>
            </div>

            <!-- 4-Bucket Column Chart inside Neumorphic Sunken Well -->
            <div class="clay-sunken-note p-5 mt-4 flex-1 flex flex-col justify-end rounded-3xl">
                <div class="grid grid-cols-4 gap-4 items-end h-52 border-b border-[#D7D0C3] pb-3 relative">
                    @foreach ($tren as $bucket)
                        @php
                            $heightPercent = $bucket['jumlah'] > 0 ? max((int) round(($bucket['jumlah'] / $maxTren) * 100), 14) : 6;
                        @endphp
                        <div class="flex flex-col items-center justify-end h-full gap-2">
                            <span class="neu-pill-tag px-2 py-0.5 text-[11px] font-black text-[#142D21]">{{ $bucket['jumlah'] }}</span>
                            <div class="w-full max-w-[48px] rounded-t-2xl transition-all duration-500 {{ $bucket['jumlah'] > 0 ? 'bg-gradient-to-t from-[#163B2B] via-[#245640] to-[#40916C] shadow-[inset_2px_2px_4px_rgba(255,255,255,0.45),0_8px_16px_rgba(27,67,50,0.22)] border border-white/30' : 'bg-[#D6CFC2] shadow-inner' }}"
                                 style="height: {{ $heightPercent }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="grid grid-cols-4 gap-4 pt-3 text-center">
                    @foreach ($tren as $bucket)
                        <span class="text-[10px] sm:text-[11px] font-bold text-[#52645B] leading-tight">{{ $bucket['label'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Panel (5 cols): Jenis Permasalahan -->
        <div class="lg:col-span-5 clay-card-content p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="pb-3.5 border-b border-[#E3DDD1] mb-4">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Sebaran Kategori
                    </span>
                    <h4 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                        Jenis Permasalahan
                    </h4>
                </div>

                <div class="space-y-4">
                    @foreach ($sebaranKategori as $kat)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-bold text-[#142D21] flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $kat['warna'] }}"></span>
                                    <span>{{ $kat['nama'] }}</span>
                                </span>
                                <span class="font-extrabold text-[#122A1E]">{{ $kat['jumlah'] }} laporan</span>
                            </div>
                            <div class="w-full h-3 rounded-full bg-[#E2DDD2] shadow-inner border border-white/60 overflow-hidden p-0.5">
                                <div class="h-full rounded-full transition-all duration-500 shadow-xs"
                                     style="width: {{ max($kat['persen'], $kat['jumlah'] > 0 ? 8 : 0) }}%; background-color: {{ $kat['warna'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
