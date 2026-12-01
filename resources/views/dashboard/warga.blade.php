@extends('layouts.warga')

@section('header-title', 'Dashboard Warga')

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

@section('warga-content')
    <!-- ================= HERO BANNER ================= -->
    <section class="clay-hero-banner hero-scenic-bg p-5 sm:p-6 lg:p-7 pb-44 sm:pb-48 md:pb-7 md:min-h-[230px] lg:min-h-[250px] mb-5 xl:mb-6 relative overflow-hidden flex items-center">
        <!-- Full-Bleed Scenic 3D Clay Garden Background -->
        <img
            src="{{ asset('images/hero-village-clay.jpg') }}"
            alt="Suasana taman lingkungan warga TUNTAS"
            loading="eager"
            decoding="async"
            class="hero-scenic-img absolute inset-x-0 bottom-0 h-56 sm:h-64 md:inset-0 md:h-full w-full object-cover object-[82%_bottom] md:object-[78%_68%] select-none pointer-events-none"
        >

        <!-- Subtle Left Readability Scrim (Desktop) -->
        <div class="hidden md:block absolute inset-0 bg-gradient-to-r from-[#DCEFE4]/80 via-[#D5EBDD]/30 to-transparent pointer-events-none"></div>

        <!-- Claymorphic Glossy Inner Bevel Overlay -->
        <div class="absolute inset-0 rounded-[32px] pointer-events-none z-20 shadow-[inset_2.5px_3px_6px_rgba(255,255,255,0.58),inset_-4px_-5px_10px_rgba(78,118,92,0.28)]"></div>

        <div class="w-full relative z-10">
            <!-- Left Hero Content -->
            <div class="max-w-lg space-y-3 sm:space-y-3.5">
                <!-- Date & Location Badge -->
                <div class="inline-flex items-center px-3 py-1 rounded-full bg-white/55 backdrop-blur-sm text-[10px] sm:text-[11px] font-bold text-[#143525] border border-white/70 shadow-2xs">
                    <span>{{ $tanggalHariIni ?? 'Senin, 23 November 2026' }} • RT {{ $rtNomor ?? '02' }} / RW {{ $rwNomor ?? '05' }}</span>
                </div>

                <!-- Main Greeting -->
                <div class="space-y-1">
                    <h3 class="text-xl sm:text-2xl lg:text-3xl font-black text-[#122A1E] tracking-tight leading-tight">
                        Selamat datang, {{ $namaPanggilan ?? 'Siti' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-[#2D4739] leading-relaxed max-w-md font-medium">
                        Lingkungan yang nyaman dimulai dari kepedulian kita bersama.
                    </p>
                </div>

                <!-- Action Button -->
                <div class="pt-0.5">
                    <a href="{{ route('warga.laporan.create') }}"
                       class="clay-btn-green inline-flex items-center gap-2 px-5 py-2.5 text-white font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all">
                        <span>Laporkan Masalah</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= 4 STAT CARDS ================= -->
    <section class="grid grid-cols-2 lg:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5 mb-5 xl:mb-7" aria-label="Ringkasan Laporan">
        
        <!-- Card 1: Laporan Saya -->
        <div class="clay-card-stat p-3.5 sm:p-4 xl:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div class="clay-icon-mint w-10 h-10 xl:w-11 xl:h-11 text-[#1B4332] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl xl:text-4xl font-black text-[#142D21]">
                    {{ $stats['total'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Laporan Saya</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Kepedulian Anda untuk lingkungan</p>
            </div>
        </div>

        <!-- Card 2: Sedang Ditangani -->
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
                    {{ $stats['sedang_ditangani'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Sedang Ditangani</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Sedang ditindaklanjuti pengurus</p>
            </div>
        </div>

        <!-- Card 3: Menunggu Verifikasi -->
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
                    {{ $stats['menunggu_verifikasi'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Menunggu Verifikasi</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Akan diperiksa oleh admin RT</p>
            </div>
        </div>

        <!-- Card 4: Laporan Selesai -->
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
                    {{ $stats['selesai'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Laporan Selesai</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Terima kasih atas partisipasi Anda</p>
            </div>
        </div>
    </section>

    <!-- ================= TWO LARGE CONTENT PANELS ================= -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6 mb-7">
        
        <!-- Left Panel: Perkembangan Laporan Saya -->
        <div class="clay-card-content p-5 sm:p-6 h-auto lg:h-[520px] xl:h-[540px] flex flex-col justify-between">
            <!-- Header (Fixed at Top) -->
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1] shrink-0">
                <div class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Setiap Laporan Berarti
                    </span>
                    <h3 class="text-[15px] sm:text-lg font-black text-[#122A1E] mt-0.5 leading-snug">
                        Perkembangan Laporan Saya
                    </h3>
                </div>
                <a href="{{ route('warga.laporan.index') }}" class="clay-pill px-3 py-1.5 inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-bold text-[#1B4332] hover:text-[#245640] transition-colors whitespace-nowrap shrink-0">
                    <span>Semua <span class="hidden sm:inline">laporan</span></span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>

            @if ($laporanTerbaru->isNotEmpty())
                <!-- Dynamic Report List (Capped to 2 items on mobile, scrollable on desktop) -->
                <div class="flex-1 lg:overflow-y-auto py-3 space-y-3 px-1 -mx-1 lg:pr-1.5 custom-scrollbar min-h-0">
                    @foreach ($laporanTerbaru as $lap)
                        <div class="clay-item-card p-3.5 sm:p-4 {{ $loop->index >= 2 ? 'hidden lg:block' : '' }}">
                            <!-- Top Row: Code & Status Badge (Never Truncated) -->
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <span class="text-[11px] font-black text-[#1E3A2B] font-mono tracking-tight bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70 shrink-0">
                                    {{ $lap->kode }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $lap->status_badge['bg'] }} {{ $lap->status_badge['text'] }} shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $lap->status_badge['dot'] }}"></span>
                                    <span>{{ $lap->status_label }}</span>
                                </span>
                            </div>

                            <!-- Category Tag -->
                            <div class="mb-1.5">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#4E6457]">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $lap->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                    <span>{{ $lap->kategori?->nama ?? 'Umum' }}</span>
                                </span>
                            </div>

                            <h4 class="text-xs sm:text-sm font-extrabold text-[#122A1E] leading-snug">{{ $lap->judul }}</h4>
                            <p class="text-xs text-[#52645B] mt-1 line-clamp-2 leading-relaxed">{{ $lap->uraian }}</p>

                            <div class="flex items-center justify-between gap-2 mt-2.5 pt-2 border-t border-[#E3DDD1] text-[10px] sm:text-[11px] text-[#6A7F73]">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <svg class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span class="truncate">{{ $lap->lokasi_detail }}</span>
                                </div>
                                <span class="shrink-0 font-medium whitespace-nowrap">{{ $lap->created_at->locale('id')->diffForHumans() }}</span>
                            </div>
                        </div>
                    @endforeach

                    @if (($stats['total'] ?? $laporanTerbaru->count()) > 2)
                        <div class="lg:hidden pt-1 text-center">
                            <a href="{{ route('warga.laporan.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#245640] hover:text-[#122A1E]">
                                <span>Lihat {{ ($stats['total'] ?? $laporanTerbaru->count()) - 2 }} laporan lainnya</span>
                                <span>→</span>
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <!-- Empty State View -->
                <div class="flex-1 flex flex-col items-center justify-center py-8 text-center">
                    <!-- Delicate Outline Leaf Icon -->
                    <div class="w-14 h-14 rounded-2xl bg-[#E8F1EB]/60 flex items-center justify-center text-[#558269] mb-4 shadow-sm border border-white">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6"/>
                        </svg>
                    </div>
                    <h4 class="font-extrabold text-sm sm:text-base text-[#153425]">
                        Belum ada laporan pribadi.
                    </h4>
                    <p class="text-xs text-[#6B8074] mt-1 max-w-xs">
                        Periksa kembali nanti atau sesuaikan pencarian dan filter.
                    </p>
                </div>
            @endif

            <!-- Bottom Helper Note (Fixed at Bottom) -->
            <div class="clay-sunken-note p-3 mt-2 flex items-start gap-2.5 text-xs text-[#52685C] shrink-0">
                <svg class="w-4 h-4 text-[#2D6A4F] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                    <path d="M2 21c0-3 1.85-5.36 5.08-6"/>
                </svg>
                <p class="leading-relaxed text-[11px] sm:text-xs">
                    Laporan yang jelas membantu pengurus menangani masalah lebih cepat. Sertakan lokasi dan kondisi yang Anda temukan.
                </p>
            </div>
        </div>

        <!-- Right Panel: Pengumuman Warga -->
        <div class="clay-card-content p-5 sm:p-6 h-auto lg:h-[520px] xl:h-[540px] flex flex-col justify-between">
            <!-- Header (Fixed at Top) -->
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1] shrink-0">
                <div class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Kabar Dari Lingkungan
                    </span>
                    <h3 class="text-[15px] sm:text-lg font-black text-[#122A1E] mt-0.5 leading-snug">
                        Pengumuman Warga
                    </h3>
                </div>
                <a href="{{ route('warga.pengumuman.index') }}" class="clay-pill px-3 py-1.5 inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-bold text-[#1B4332] hover:text-[#245640] transition-colors whitespace-nowrap shrink-0">
                    <span>Semua</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>

            @if ($pengumumanTerbaru->isNotEmpty())
                <!-- Dynamic Announcement List (Capped to 2 items on mobile, scrollable on desktop) -->
                <div class="flex-1 lg:overflow-y-auto py-3 space-y-3 px-1 -mx-1 lg:pr-1.5 custom-scrollbar min-h-0">
                    @foreach ($pengumumanTerbaru as $pengumuman)
                        <div class="clay-item-card p-3.5 sm:p-4 {{ $loop->index >= 2 ? 'hidden lg:block' : '' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide {{ $pengumuman->jenis_badge['bg'] }} {{ $pengumuman->jenis_badge['text'] }}">
                                        {{ $pengumuman->jenis_badge['label'] }}
                                    </span>
                                    <span class="text-[11px] font-bold text-[#2D6A4F]">
                                        {{ $pengumuman->wilayah?->tingkat === 'rw' ? 'RW ' . $pengumuman->wilayah->nomor : 'RT ' . $pengumuman->wilayah?->nomor }}
                                    </span>
                                </div>
                                <span class="text-[10px] sm:text-[11px] text-[#6A7F73] font-medium shrink-0 whitespace-nowrap">
                                    {{ ($pengumuman->terbit_at ?? $pengumuman->created_at)->locale('id')->diffForHumans() }}
                                </span>
                            </div>
                            <h4 class="text-xs sm:text-sm font-extrabold text-[#122A1E] leading-snug">{{ $pengumuman->judul }}</h4>
                            <p class="text-xs text-[#52645B] mt-1 line-clamp-2 leading-relaxed">{{ $pengumuman->isi }}</p>
                            <div class="flex items-center justify-between gap-2 mt-2.5 pt-2 border-t border-[#E3DDD1] text-[10px] sm:text-[11px] text-[#6A7F73]">
                                <span class="truncate">Oleh: <strong class="text-[#142D21] font-semibold">{{ $pengumuman->pembuat?->nama ?? 'Pengurus Lingkungan' }}</strong></span>
                                <span class="text-[#245640] font-bold shrink-0">Pengumuman Resmi</span>
                            </div>
                        </div>
                    @endforeach

                    @if ($pengumumanTerbaru->count() > 2)
                        <div class="lg:hidden pt-1 text-center">
                            <a href="{{ route('warga.pengumuman.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#245640] hover:text-[#122A1E]">
                                <span>Lihat {{ $pengumumanTerbaru->count() - 2 }} pengumuman lainnya</span>
                                <span>→</span>
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <!-- Empty State View -->
                <div class="flex-1 flex flex-col items-center justify-center py-8 text-center">
                    <!-- Delicate Outline Leaf Icon -->
                    <div class="w-14 h-14 rounded-2xl bg-[#E8F1EB]/60 flex items-center justify-center text-[#558269] mb-4 shadow-sm border border-white">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6"/>
                        </svg>
                    </div>
                    <h4 class="font-extrabold text-sm sm:text-base text-[#153425]">
                        Belum ada pengumuman untuk wilayah Anda.
                    </h4>
                    <p class="text-xs text-[#6B8074] mt-1 max-w-xs">
                        Periksa kembali nanti atau sesuaikan pencarian dan filter.
                    </p>
                </div>
            @endif

            <!-- Bottom Helper Note (Fixed at Bottom - Perfectly Balanced with Left Panel) -->
            <div class="clay-sunken-note p-3 mt-2 flex items-start gap-2.5 text-xs text-[#52685C] shrink-0">
                <svg class="w-4 h-4 text-[#2D6A4F] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="leading-relaxed text-[11px] sm:text-xs">
                    Pengumuman diterbitkan langsung oleh Ketua RT & RW untuk keterbukaan informasi dan koordinasi seluruh warga.
                </p>
            </div>
        </div>
    </section>

    <!-- ================= BOTTOM MAP BANNER ================= -->
    <section class="clay-bottom-banner p-5 sm:p-6 mb-8 relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="clay-icon-mint w-12 h-12 text-[#1B4332] flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </div>
                <div>
                    <h4 class="font-extrabold text-sm sm:text-base text-[#122A1E]">
                        Kenali kondisi di sekitar Anda
                    </h4>
                    <p class="text-xs sm:text-sm text-[#4E6457] mt-0.5">
                        Lihat sebaran laporan warga melalui peta lingkungan RT {{ $rtNomor ?? '02' }}.
                    </p>
                </div>
            </div>
            <div class="shrink-0">
                <a href="{{ route('warga.peta.index') }}" class="clay-pill px-5 py-2.5 inline-flex items-center gap-2 text-xs font-bold text-[#153425] hover:text-[#245640] transition-transform">
                    <span>Lihat peta</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>
@endsection
