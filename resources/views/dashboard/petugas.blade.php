@extends('layouts.petugas')

@section('header-title', 'Dashboard Petugas')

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

@section('petugas-content')
    <!-- ================= HERO BANNER ================= -->
    <section class="clay-hero-banner hero-scenic-bg p-5 sm:p-6 lg:p-7 pb-44 sm:pb-48 md:pb-7 md:min-h-[230px] lg:min-h-[250px] mb-5 xl:mb-6 relative overflow-hidden flex items-center">
        <!-- Full-Bleed Scenic 3D Clay Garden Background -->
        <img
            src="{{ asset('images/hero-village-clay.jpg') }}"
            alt="Suasana taman lingkungan TUNTAS"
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
                <!-- Date & Team Badge -->
                <div class="inline-flex items-center px-3 py-1 rounded-full bg-white/55 backdrop-blur-sm text-[10px] sm:text-[11px] font-bold text-[#143525] border border-white/70 shadow-2xs">
                    <span>{{ $tanggalHariIni ?? 'Senin, 14 Desember 2026' }} • Tim Kebersihan</span>
                </div>

                <!-- Main Greeting -->
                <div class="space-y-1">
                    <h3 class="text-xl sm:text-2xl lg:text-3xl font-black text-[#122A1E] tracking-tight leading-tight">
                        Selamat bertugas, {{ $namaPanggilan ?? 'Petugas' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-[#2D4739] leading-relaxed max-w-md font-medium">
                        Setiap tindakan Anda membawa perubahan nyata bagi lingkungan.
                    </p>
                </div>

                <!-- Action Button -->
                <div class="pt-0.5">
                    <a href="{{ route('petugas.tugas') }}"
                       class="clay-btn-green inline-flex items-center gap-2 px-5 py-2.5 text-white font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all">
                        <span>Lihat Tugas Saya</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= 4 STAT CARDS ================= -->
    <section class="grid grid-cols-2 lg:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5 mb-5 xl:mb-7" aria-label="Ringkasan Tugas">
        <!-- Card 1: Tugas Aktif -->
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
                    {{ $stats['tugas_aktif'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Tugas Aktif</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Ditugaskan ke Tim Kebersihan</p>
            </div>
        </div>

        <!-- Card 2: Sedang Diproses -->
        <div class="clay-card-stat p-3.5 sm:p-4 xl:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div class="clay-icon-blue w-10 h-10 xl:w-11 xl:h-11 text-[#1D4ED8] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl xl:text-4xl font-black text-[#142D21]">
                    {{ $stats['sedang_diproses'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Sedang Diproses</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Pekerjaan yang sedang berjalan</p>
            </div>
        </div>

        <!-- Card 3: Prioritas Tinggi -->
        <div class="clay-card-stat p-3.5 sm:p-4 xl:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div class="clay-icon-amber w-10 h-10 xl:w-11 xl:h-11 text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl xl:text-4xl font-black text-[#142D21]">
                    {{ $stats['prioritas_tinggi'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Prioritas Tinggi</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Perlu didahulukan penanganannya</p>
            </div>
        </div>

        <!-- Card 4: Tugas Selesai -->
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
                    {{ $stats['tugas_selesai'] ?? 0 }}
                </span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1 truncate">Tugas Selesai</h4>
                <p class="text-[11px] sm:text-xs text-[#6A7F73] mt-0.5 line-clamp-1">Kontribusi untuk warga RW {{ $rwNomor ?? '05' }}</p>
            </div>
        </div>
    </section>

    <!-- ================= MAIN 2-COLUMN WORKSPACE ================= -->
    <section id="tugas-perlu-perhatian" class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 mb-6">
        <!-- Left Column (2/3): Tugas Perlu Perhatian -->
        <div class="lg:col-span-2 clay-card-content p-5 sm:p-6 h-auto lg:h-[520px] xl:h-[540px] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1] shrink-0">
                <div class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Fokus Pekerjaan</span>
                    <h3 class="text-[15px] sm:text-lg font-black text-[#122A1E] mt-0.5 leading-snug">Tugas Perlu Perhatian</h3>
                </div>
                <a href="{{ route('petugas.tugas') }}" class="clay-pill px-3 py-1.5 inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-bold text-[#1B4332] hover:text-[#245640] transition-colors whitespace-nowrap shrink-0">
                    <span>Semua <span class="hidden sm:inline">tugas</span></span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>

            @if (($tugasPerluPerhatian ?? collect())->isEmpty())
                <div class="flex-1 flex flex-col items-center justify-center py-8 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-[#E8F1EB]/60 flex items-center justify-center text-[#558269] mb-4 shadow-sm border border-white">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h4 class="font-extrabold text-sm sm:text-base text-[#153425]">Semua tugas sudah ditangani.</h4>
                    <p class="text-xs text-[#6B8074] mt-1 max-w-xs">
                        Periksa kembali nanti atau sesuaikan pencarian dan filter.
                    </p>
                </div>
            @else
                <div class="flex-1 lg:overflow-y-auto py-3 space-y-3 px-1 -mx-1 lg:pr-1.5 custom-scrollbar min-h-0">
                    @foreach ($tugasPerluPerhatian as $penugasan)
                        @php
                            $kasus = $penugasan->kasus;
                            $prioritas = $kasus?->prioritas ?? 'sedang';
                            $prioritasBadge = match ($prioritas) {
                                'mendesak', 'darurat', 'tinggi' => 'bg-[#FEE2E2] text-[#991B1B]',
                                'sedang' => 'bg-[#FEF3C7] text-[#B45309]',
                                default => 'bg-[#D8F3DC] text-[#1B4332]',
                            };
                            $statusBadge = match ($penugasan->status) {
                                'dikerjakan', 'diproses', 'diterima' => 'bg-[#DBEAFE] text-[#1D4ED8]',
                                default => 'bg-[#EFECE5] text-[#3B5246]',
                            };
                            $statusLabel = match ($penugasan->status) {
                                'dikerjakan', 'diproses', 'diterima' => 'Sedang Dikerjakan',
                                default => 'Ditugaskan',
                            };
                            $isWorking = in_array($penugasan->status, ['dikerjakan', 'diproses', 'diterima'], true);
                        @endphp
                        <div role="button"
                             tabindex="0"
                             onclick="openPetugasTaskModal('{{ $penugasan->id }}')"
                             onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); openPetugasTaskModal('{{ $penugasan->id }}'); }"
                             class="clay-item-card p-3.5 sm:p-4 cursor-pointer {{ $isWorking ? 'ring-1 ring-[#93C5FD] border-l-4 border-l-[#2563EB]' : '' }} {{ $loop->index >= 2 ? 'hidden lg:block' : '' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($kasus?->kode)
                                        <span class="text-[11px] font-black text-[#1E3A2B] font-mono tracking-tight bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70 shrink-0 whitespace-nowrap">
                                            {{ $kasus->kode }}
                                        </span>
                                    @else
                                        <span class="text-[11px] font-black text-[#1E3A2B] bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70 shrink-0 whitespace-nowrap">
                                            Penugasan
                                        </span>
                                    @endif
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $statusBadge }} shrink-0 whitespace-nowrap">
                                        {{ $statusLabel }}
                                    </span>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $prioritasBadge }} shrink-0 whitespace-nowrap">
                                    Prioritas {{ ucfirst($prioritas) }}
                                </span>
                            </div>

                            @if ($kasus?->kategori)
                                <div class="mb-1.5">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#4E6457]">
                                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $kasus->kategori->warna_peta ?? '#2D6A4F' }}"></span>
                                        <span>{{ $kasus->kategori->nama }}</span>
                                    </span>
                                </div>
                            @endif

                            <h4 class="text-xs sm:text-sm font-extrabold text-[#122A1E] leading-snug">
                                {{ $kasus?->judul ?? 'Penugasan Lapangan' }}
                            </h4>
                            @if (! empty($penugasan->instruksi))
                                <p class="text-xs text-[#52645B] mt-1 line-clamp-2 leading-relaxed">{{ $penugasan->instruksi }}</p>
                            @endif

                            <div class="flex flex-wrap items-center justify-between gap-2 mt-2.5 pt-2 border-t border-[#E3DDD1] text-[10px] sm:text-[11px] text-[#6A7F73]">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-[#1B4332]">{{ $statusLabel }}</span>
                                    <span class="text-[#94A69C]">•</span>
                                    <span class="font-medium whitespace-nowrap">
                                        {{ optional($penugasan->ditugaskan_at)?->locale('id')->diffForHumans() ?? 'Baru saja' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5" onclick="event.stopPropagation()">
                                    @if ($penugasan->status === 'ditugaskan')
                                        <form action="{{ route('petugas.tugas.status', $penugasan) }}" method="POST" class="inline m-0">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="dikerjakan">
                                            <button type="submit" class="clay-btn-green px-3 py-1 text-[10px] font-bold text-white cursor-pointer">
                                                Terima &amp; Kerjakan
                                            </button>
                                        </form>
                                    @else
                                        <button type="button"
                                                onclick="openPetugasTaskModal('{{ $penugasan->id }}', 'complete')"
                                                class="clay-btn-green px-3 py-1 text-[10px] font-bold text-white cursor-pointer">
                                            Konfirmasi Selesai
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @if ($tugasPerluPerhatian->count() > 2)
                        <div class="lg:hidden pt-1 text-center">
                            <a href="{{ route('petugas.tugas') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#245640] hover:text-[#122A1E]">
                                <span>Lihat {{ $tugasPerluPerhatian->count() - 2 }} tugas lainnya</span>
                                <span>→</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            <div class="clay-sunken-note p-3 mt-2 flex items-start gap-2.5 text-xs text-[#52685C] shrink-0">
                <svg class="w-4 h-4 text-[#2D6A4F] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="leading-relaxed text-[11px] sm:text-xs">
                    Prioritaskan tugas berlabel mendesak atau tinggi terlebih dahulu dan perbarui catatan lapangan setelah penanganan.
                </p>
            </div>
        </div>

        <!-- Right Column (1/3): Safety & Team Info Card -->
        <div id="riwayat-pekerjaan" class="clay-card-content p-5 sm:p-6 h-auto lg:h-[520px] xl:h-[540px] flex flex-col justify-between space-y-5">
            <div>
                <div class="clay-icon-mint w-10 h-10 text-[#1B4332] flex items-center justify-center mb-4">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                </div>

                <h3 class="text-base sm:text-lg font-black text-[#122A1E] leading-snug">
                    Utamakan keselamatan, tuntaskan dengan kepedulian.
                </h3>
                <p class="text-xs text-[#5B6D63] leading-relaxed mt-2">
                    Gunakan alat pelindung yang sesuai, koordinasikan kondisi lapangan dengan pengurus RT, dan perbarui catatan setelah penanganan.
                </p>
            </div>

            <div class="pt-4 border-t border-[#E3DDD1]">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-[#687C71]">Tim Anda</span>
                <span class="block text-sm font-extrabold text-[#122A1E] mt-1">Tim Kebersihan</span>
                <span class="block text-[11px] text-[#687C71] mt-0.5">Wilayah kerja: seluruh RT di RW {{ $rwNomor ?? '05' }}</span>

                <div class="mt-4">
                    <a href="{{ route('petugas.riwayat') }}" class="clay-pill inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-[#142D21] hover:text-[#245640] transition-colors">
                        <span>Riwayat pekerjaan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <x-petugas-task-modal :tugas-detail-map="$tugasDetailMap ?? []" />
@endsection
