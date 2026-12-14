@extends('layouts.admin-rt')

@section('header-title', 'Kelola Kasus')
@section('search-action', route('admin-rt.kasus.index'))
@section('search-placeholder', 'Cari kode atau judul kasus...')

@section('admin-rt-content')
<div class="space-y-5 xl:space-y-6">

    <!-- Subtitle & Primary CTA -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs sm:text-sm text-[#4E6457]">
            Koordinasikan tim, tentukan prioritas, dan pantau penanganan hingga tuntas.
        </p>
        <button type="button"
                onclick="document.getElementById('buat-kasus-modal').classList.remove('hidden')"
                class="clay-btn-green px-4 py-2.5 text-xs font-bold text-white shadow-sm inline-flex items-center gap-2 shrink-0 self-start sm:self-auto">
            <span>+ Buat Kasus Baru</span>
        </button>
    </section>

    <!-- ================= 4 STAT CARDS ================= -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5" aria-label="Ringkasan Status Kasus">
        <!-- Card 1: Menunggu -->
        <a href="{{ route('admin-rt.kasus.index', ['status' => 'menunggu']) }}"
           class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between transition-transform hover:-translate-y-0.5">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-mint w-11 h-11 text-[#1B4332] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $tabCounts['menunggu'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Menunggu</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Kasus menunggu penugasan</p>
            </div>
        </a>

        <!-- Card 2: Diproses -->
        <a href="{{ route('admin-rt.kasus.index', ['status' => 'diproses']) }}"
           class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between transition-transform hover:-translate-y-0.5">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-blue w-11 h-11 text-[#1D4ED8] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $tabCounts['diproses'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Diproses</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Kasus dalam tahap penanganan</p>
            </div>
        </a>

        <!-- Card 3: Menunggu Verifikasi Warga -->
        <a href="{{ route('admin-rt.kasus.index', ['status' => 'menunggu_konfirmasi']) }}"
           class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between transition-transform hover:-translate-y-0.5">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-amber w-11 h-11 text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $tabCounts['menunggu_konfirmasi'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Menunggu Verifikasi Warga</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Menunggu konfirmasi selesai</p>
            </div>
        </a>

        <!-- Card 4: Selesai -->
        <a href="{{ route('admin-rt.kasus.index', ['status' => 'selesai']) }}"
           class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between transition-transform hover:-translate-y-0.5">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-emerald w-11 h-11 text-[#15803D] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $tabCounts['selesai'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Selesai</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Sudah selesai ditangani</p>
            </div>
        </a>
    </section>

    <!-- ================= MAIN TABLE CARD: DAFTAR KASUS ================= -->
    <section class="clay-card-content p-5 sm:p-6 flex flex-col justify-between min-h-[420px]">
        <div>
            <!-- Header & 2 Filter Dropdowns -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-[#E3DDD1]">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Penanganan Lingkungan
                    </span>
                    <div class="flex items-center gap-2.5 mt-0.5">
                        <h3 class="text-base sm:text-lg font-black text-[#122A1E]">Daftar Kasus</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#E8F1EC] text-[#1B4332] text-xs font-extrabold">
                            {{ $kasusList->total() }}
                        </span>
                    </div>
                </div>

                <!-- 2 Custom Clay Dropdown Filters (Semua Status, Semua Prioritas) -->
                @php
                    $statusLabels = [
                        'semua' => 'Semua Status',
                        'menunggu' => 'Menunggu',
                        'diproses' => 'Diproses',
                        'menunggu_konfirmasi' => 'Menunggu Verifikasi Warga',
                        'selesai' => 'Selesai',
                        'dibuka_kembali' => 'Dibuka Kembali',
                    ];
                    $activeStatusLabel = $statusLabels[$activeStatus] ?? 'Semua Status';

                    $prioritasLabels = [
                        'semua' => 'Semua Prioritas',
                        'mendesak' => 'Mendesak',
                        'tinggi' => 'Tinggi',
                        'sedang' => 'Sedang',
                        'rendah' => 'Rendah',
                    ];
                    $activePrioritasLabel = $prioritasLabels[$activePrioritas ?? 'semua'] ?? 'Semua Prioritas';
                @endphp

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 w-full lg:w-auto">
                    <!-- Custom Dropdown: Status -->
                    <div class="relative min-w-0">
                        <button type="button"
                                onclick="toggleClayFilter('kasus-filter-status-menu', event)"
                                class="clay-select-trigger w-full sm:w-auto px-3.5 py-2 flex items-center justify-between gap-2 text-xs font-bold text-[#142D21] whitespace-nowrap">
                            <span class="truncate">{{ $activeStatusLabel }}</span>
                            <svg id="kasus-filter-status-chevron" class="w-3.5 h-3.5 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="kasus-filter-status-menu"
                             data-clay-dropdown
                             data-clay-chevron="kasus-filter-status-chevron"
                             class="clay-dropdown-panel hidden absolute left-0 sm:left-auto sm:right-0 mt-2 w-56 max-w-[calc(100vw-1.5rem)] p-2 z-[1050] space-y-1">
                            @foreach ($statusLabels as $sKey => $sLabel)
                                <a href="{{ route('admin-rt.kasus.index', array_filter(['status' => $sKey !== 'semua' ? $sKey : null, 'prioritas' => ($activePrioritas ?? 'semua') !== 'semua' ? $activePrioritas : null, 'q' => $search !== '' ? $search : null])) }}"
                                   class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] {{ $activeStatus === $sKey ? 'is-selected' : '' }}">
                                    <span>{{ $sLabel }}</span>
                                    @if ($activeStatus === $sKey)
                                        <span class="text-[#1B4332]">✓</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Custom Dropdown: Prioritas -->
                    <div class="relative min-w-0">
                        <button type="button"
                                onclick="toggleClayFilter('kasus-filter-prioritas-menu', event)"
                                class="clay-select-trigger w-full sm:w-auto px-3.5 py-2 flex items-center justify-between gap-2 text-xs font-bold text-[#142D21] whitespace-nowrap">
                            <span class="truncate">{{ $activePrioritasLabel }}</span>
                            <svg id="kasus-filter-prioritas-chevron" class="w-3.5 h-3.5 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="kasus-filter-prioritas-menu"
                             data-clay-dropdown
                             data-clay-chevron="kasus-filter-prioritas-chevron"
                             class="clay-dropdown-panel hidden absolute right-0 mt-2 w-48 max-w-[calc(100vw-1.5rem)] p-2 z-[1050] space-y-1">
                            @foreach ($prioritasLabels as $pKey => $pLabel)
                                <a href="{{ route('admin-rt.kasus.index', array_filter(['status' => $activeStatus !== 'semua' ? $activeStatus : null, 'prioritas' => $pKey !== 'semua' ? $pKey : null, 'q' => $search !== '' ? $search : null])) }}"
                                   class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] {{ ($activePrioritas ?? 'semua') === $pKey ? 'is-selected' : '' }}">
                                    <span>{{ $pLabel }}</span>
                                    @if (($activePrioritas ?? 'semua') === $pKey)
                                        <span class="text-[#1B4332]">✓</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @if ($kasusList->isNotEmpty())
                <!-- Desktop Table View -->
                <div class="hidden md:block overflow-x-auto lg:overflow-visible mt-2">
                    <table class="w-full table-fixed text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E3DDD1] text-[11px] font-bold text-[#6B8074]">
                                <th class="w-[13%] py-3 pr-2 whitespace-nowrap">ID Kasus</th>
                                <th class="w-[26%] py-3 px-2">Judul &amp; Kategori</th>
                                <th class="w-[10%] py-3 px-2 whitespace-nowrap">Prioritas</th>
                                <th class="w-[15%] py-3 px-2 whitespace-nowrap">Petugas</th>
                                <th class="w-[9%] py-3 px-2 whitespace-nowrap">Laporan</th>
                                <th class="w-[15%] py-3 px-2 whitespace-nowrap">Status</th>
                                <th class="w-[12%] py-3 pl-2 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE7DC] text-xs">
                            @foreach ($kasusList as $kasus)
                                @php
                                    $penugasanTerakhir = $kasus->penugasans->last();
                                @endphp
                                <tr class="hover:bg-[#F7F4ED]/70 transition-colors">
                                    <td class="py-3.5 pr-2 whitespace-nowrap">
                                        <span class="font-mono text-[10px] font-black text-[#1E3A2B] bg-[#EFECE5] px-1.5 py-1 rounded-md border border-white/70 inline-block max-w-full truncate">
                                            {{ $kasus->kode }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-2">
                                        <div class="group/tip relative">
                                            <p class="font-extrabold text-[#122A1E] truncate">{{ $kasus->judul }}</p>
                                            <span class="inline-flex items-center gap-1.5 text-[11px] text-[#60776C] mt-0.5 max-w-full">
                                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $kasus->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                                <span class="truncate">{{ $kasus->kategori?->nama ?? 'Umum' }}</span>
                                            </span>
                                            <div class="hidden group-hover/tip:block absolute left-0 bottom-full mb-2 z-[1080] clay-dropdown-panel px-3 py-2 text-[11px] text-[#122A1E] w-max max-w-[280px] whitespace-normal shadow-xl pointer-events-none">
                                                <span class="block font-extrabold leading-snug">{{ $kasus->judul }}</span>
                                                <span class="block text-[10px] text-[#60776C] mt-0.5">{{ $kasus->kategori?->nama ?? 'Umum' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-2 whitespace-nowrap">
                                        <span class="px-2 py-1 rounded-full text-[10px] font-extrabold {{ $kasus->prioritas_badge['bg'] }} {{ $kasus->prioritas_badge['text'] }}">
                                            {{ $kasus->prioritas_label }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-2 text-[11px] text-[#3B5246] font-semibold">
                                        <div class="group/tip relative">
                                            <span class="block truncate">{{ $penugasanTerakhir?->petugas?->nama ?? 'Belum ditugaskan' }}</span>
                                            <div class="hidden group-hover/tip:block absolute left-0 bottom-full mb-2 z-[1080] clay-dropdown-panel px-3 py-1.5 text-[11px] font-semibold text-[#122A1E] w-max max-w-[220px] whitespace-normal shadow-xl pointer-events-none">
                                                {{ $penugasanTerakhir?->petugas?->nama ?? 'Belum ditugaskan' }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-2 whitespace-nowrap text-[11px] font-bold text-[#142D21]">
                                        {{ $kasus->reports->count() }} laporan
                                    </td>
                                    <td class="py-3.5 px-2 whitespace-nowrap">
                                        @php
                                            $rowStatuses = [
                                                'menunggu' => 'Menunggu',
                                                'diproses' => 'Diproses',
                                                'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
                                                'selesai' => 'Selesai',
                                                'dibuka_kembali' => 'Dibuka Kembali',
                                            ];
                                        @endphp
                                        <div class="relative inline-block">
                                            <button type="button"
                                                    onclick="toggleClayFilter('kasus-row-status-{{ $kasus->id }}', event)"
                                                    class="min-w-[132px] px-2.5 py-1.5 rounded-full text-[10px] font-extrabold inline-flex items-center justify-center gap-1 border border-white/80 shadow-[0_4px_10px_-2px_rgba(135,120,100,0.18),inset_1.5px_1.5px_3px_rgba(255,255,255,0.85),inset_-1.5px_-2px_4px_rgba(0,0,0,0.06)] cursor-pointer {{ $kasus->status_badge['bg'] }} {{ $kasus->status_badge['text'] }}">
                                                <span>{{ $kasus->status_label }}</span>
                                                <svg class="w-3 h-3 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>

                                            <div id="kasus-row-status-{{ $kasus->id }}"
                                                 data-clay-dropdown
                                                 class="clay-dropdown-panel hidden absolute left-0 mt-1.5 w-48 p-1.5 z-[1050] space-y-1 text-left">
                                                @foreach ($rowStatuses as $stKey => $stLabel)
                                                    <form action="{{ route('admin-rt.kasus.update', $kasus) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="prioritas" value="{{ $kasus->prioritas }}">
                                                        <input type="hidden" name="status" value="{{ $stKey }}">
                                                        <button type="submit"
                                                                class="clay-dropdown-option w-full px-3 py-1.5 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left {{ $kasus->status === $stKey ? 'is-selected' : '' }}">
                                                            <span>{{ $stLabel }}</span>
                                                            @if ($kasus->status === $stKey)
                                                                <span class="text-[#1B4332]">✓</span>
                                                            @endif
                                                        </button>
                                                    </form>
                                                @endforeach
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 pl-2 text-right whitespace-nowrap">
                                        <button type="button"
                                                onclick="openTugaskanModal('{{ $kasus->id }}', @js($kasus->kode), @js($kasus->judul))"
                                                class="clay-btn-green px-3 py-1.5 text-[11px] font-bold text-white shadow-xs cursor-pointer">
                                            {{ $penugasanTerakhir ? 'Ganti Petugas' : 'Tugaskan' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="md:hidden space-y-3 mt-4">
                    @foreach ($kasusList as $kasus)
                        @php
                            $penugasanTerakhir = $kasus->penugasans->last();
                        @endphp
                        <div class="clay-item-card p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[10px] font-black text-[#1E3A2B] bg-[#EFECE5] px-2 py-0.5 rounded-md">
                                    {{ $kasus->kode }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $kasus->prioritas_badge['bg'] }} {{ $kasus->prioritas_badge['text'] }}">
                                    {{ $kasus->prioritas_label }}
                                </span>
                            </div>
                            <h4 class="text-xs font-extrabold text-[#122A1E]">{{ $kasus->judul }}</h4>
                            <p class="text-[11px] text-[#60776C]">Petugas: {{ $penugasanTerakhir?->petugas?->nama ?? 'Belum ditugaskan' }} • {{ $kasus->reports->count() }} laporan</p>
                            <div class="flex items-center justify-between pt-2 border-t border-[#E3DDD1]">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $kasus->status_badge['bg'] }} {{ $kasus->status_badge['text'] }}">
                                    <span>{{ $kasus->status_label }}</span>
                                </span>
                                <button type="button"
                                        onclick="openTugaskanModal('{{ $kasus->id }}', @js($kasus->kode), @js($kasus->judul))"
                                        class="clay-btn-green px-3 py-1 text-[10px] font-bold text-white">
                                    {{ $penugasanTerakhir ? 'Ganti Petugas' : 'Tugaskan' }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <!-- Empty State (Matching Screenshot) -->
                <div class="py-16 sm:py-20 text-center flex flex-col items-center justify-center">
                    <h4 class="text-sm sm:text-base font-extrabold text-[#142D21]">Tidak ada data yang sesuai</h4>
                    <p class="text-xs text-[#6B8074] mt-1 max-w-sm">
                        Coba kata kunci lain atau sesuaikan filter Anda.
                    </p>
                    <a href="{{ route('admin-rt.kasus.index') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#1B4332] hover:text-[#245640] mt-4">
                        <span>Reset filter</span>
                        <span>→</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- Table Footer & Pagination -->
        <div class="pt-4 mt-4 border-t border-[#E3DDD1] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[11px] text-[#6A7F73]">
            <span class="text-center sm:text-left">
                Menampilkan {{ $kasusList->count() }} dari {{ $kasusList->total() }} kasus
            </span>

            <div class="flex items-center justify-between sm:justify-end gap-2 w-full sm:w-auto">
                @if ($kasusList->onFirstPage())
                    <span class="clay-pill px-3.5 py-1.5 text-xs font-bold text-[#9BA9A1] opacity-70 cursor-not-allowed">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $kasusList->previousPageUrl() }}" class="clay-pill px-3.5 py-1.5 text-xs font-bold text-[#1B4332] hover:text-[#245640]">
                        Sebelumnya
                    </a>
                @endif

                <span class="px-2.5 py-1 text-xs font-extrabold text-[#142D21]">
                    {{ $kasusList->currentPage() }} / {{ max($kasusList->lastPage(), 1) }}
                </span>

                @if ($kasusList->hasMorePages())
                    <a href="{{ $kasusList->nextPageUrl() }}" class="clay-pill px-3.5 py-1.5 text-xs font-bold text-[#1B4332] hover:text-[#245640]">
                        Berikutnya
                    </a>
                @else
                    <span class="clay-pill px-3.5 py-1.5 text-xs font-bold text-[#9BA9A1] opacity-70 cursor-not-allowed">
                        Berikutnya
                    </span>
                @endif
            </div>
        </div>
    </section>
</div>

<!-- Modal Buat Kasus Baru -->
<div id="buat-kasus-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-xl max-h-[90vh] overflow-y-auto custom-scrollbar p-5 sm:p-7 space-y-4 shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3.5 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Koordinasi Lapangan</span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">Buat Kasus Baru RT {{ $rtNomor }}</h3>
            </div>
            <button type="button" onclick="document.getElementById('buat-kasus-modal').classList.add('hidden')" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        @php
            $firstKat = $kategoris->first();
        @endphp
        <form action="{{ route('admin-rt.kasus.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Judul Kasus</label>
                <input type="text" name="judul" required placeholder="Contoh: Pembersihan Saluran Air Gang Melati"
                       class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-2.5 text-xs font-semibold text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <!-- Custom Dropdown: Kategori -->
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Kategori</label>
                    <input type="hidden" name="kategori_id" id="kasus-kategori-input" value="{{ $firstKat?->id }}">
                    <div class="relative">
                        <button type="button"
                                onclick="toggleClayFilter('kasus-modal-kategori-menu', event)"
                                class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-2xl">
                            <span id="kasus-kategori-label" class="truncate">{{ $firstKat?->nama ?? 'Pilih Kategori' }}</span>
                            <svg id="kasus-modal-kategori-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="kasus-modal-kategori-menu"
                             data-clay-dropdown
                             data-clay-chevron="kasus-modal-kategori-chevron"
                             class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] max-h-48 overflow-y-auto space-y-1">
                            @foreach ($kategoris as $kat)
                                <button type="button"
                                        data-value="{{ $kat->id }}"
                                        onclick="selectClayFormOption('kasus-kategori-input', 'kasus-kategori-label', 'kasus-modal-kategori-menu', '{{ $kat->id }}', @js($kat->nama))"
                                        class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left {{ $firstKat && $firstKat->id === $kat->id ? 'is-selected' : '' }}">
                                    <span class="truncate">{{ $kat->nama }}</span>
                                    <span data-check class="text-[#1B4332] {{ $firstKat && $firstKat->id === $kat->id ? '' : 'hidden' }}">✓</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Custom Dropdown: Prioritas -->
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Prioritas</label>
                    <input type="hidden" name="prioritas" id="kasus-prioritas-input" value="sedang">
                    <div class="relative">
                        <button type="button"
                                onclick="toggleClayFilter('kasus-modal-prioritas-menu', event)"
                                class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-2xl">
                            <span id="kasus-prioritas-label">Sedang</span>
                            <svg id="kasus-modal-prioritas-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="kasus-modal-prioritas-menu"
                             data-clay-dropdown
                             data-clay-chevron="kasus-modal-prioritas-chevron"
                             class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] space-y-1">
                            @foreach (['sedang' => 'Sedang', 'tinggi' => 'Tinggi', 'mendesak' => 'Mendesak', 'rendah' => 'Rendah'] as $pKey => $pLabel)
                                <button type="button"
                                        data-value="{{ $pKey }}"
                                        onclick="selectClayFormOption('kasus-prioritas-input', 'kasus-prioritas-label', 'kasus-modal-prioritas-menu', '{{ $pKey }}', '{{ $pLabel }}')"
                                        class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left {{ $pKey === 'sedang' ? 'is-selected' : '' }}">
                                    <span>{{ $pLabel }}</span>
                                    <span data-check class="text-[#1B4332] {{ $pKey === 'sedang' ? '' : 'hidden' }}">✓</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Deskripsi Penanganan</label>
                <textarea name="deskripsi" rows="3" required placeholder="Jelaskan rencana penanganan kasus..."
                          class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-3 text-xs font-medium text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30 resize-none"></textarea>
            </div>

            @if ($laporanSiapGabung->isNotEmpty())
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Gabungkan Laporan Warga (Opsional)</label>
                    <div class="clay-sunken-note max-h-40 overflow-y-auto space-y-2 p-3 rounded-2xl custom-scrollbar">
                        @foreach ($laporanSiapGabung as $lap)
                            <label class="clay-item-card p-2.5 flex items-center gap-2.5 text-xs text-[#142D21] cursor-pointer">
                                <input type="checkbox" name="laporan_ids[]" value="{{ $lap->id }}" class="w-4 h-4 accent-[#1B4332] shrink-0">
                                <span class="font-mono text-[10px] font-black text-[#1E3A2B] bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70 shrink-0 whitespace-nowrap">{{ $lap->kode }}</span>
                                <span class="font-semibold truncate min-w-0 flex-1">{{ $lap->judul }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <!-- Custom Dropdown: Tugaskan Petugas -->
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Tugaskan Petugas (Opsional)</label>
                    <input type="hidden" name="petugas_id" id="kasus-petugas-input" value="">
                    <div class="relative">
                        <button type="button"
                                onclick="toggleClayFilter('kasus-modal-petugas-menu', event)"
                                class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-2xl">
                            <span id="kasus-petugas-label" class="truncate text-[#798D82] font-semibold">Pilih petugas (opsional)</span>
                            <svg id="kasus-modal-petugas-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="kasus-modal-petugas-menu"
                             data-clay-dropdown
                             data-clay-chevron="kasus-modal-petugas-chevron"
                             class="clay-dropdown-panel hidden absolute left-0 right-0 bottom-full mb-2 p-2 z-[1060] max-h-48 overflow-y-auto space-y-1">
                            <button type="button"
                                    data-value=""
                                    onclick="selectClayFormOption('kasus-petugas-input', 'kasus-petugas-label', 'kasus-modal-petugas-menu', '', 'Pilih petugas (opsional)')"
                                    class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#60776C] text-left is-selected">
                                <span>Belum ditugaskan</span>
                                <span data-check class="text-[#1B4332]">✓</span>
                            </button>
                            @foreach ($petugasList as $p)
                                <button type="button"
                                        data-value="{{ $p->id }}"
                                        onclick="selectClayFormOption('kasus-petugas-input', 'kasus-petugas-label', 'kasus-modal-petugas-menu', '{{ $p->id }}', @js($p->nama))"
                                        class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left">
                                    <span class="truncate">{{ $p->nama }}</span>
                                    <span data-check class="text-[#1B4332] hidden">✓</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Target Selesai (Opsional)</label>
                    <x-clay-datepicker name="target_selesai" placeholder="Pilih tanggal target..." />
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-2 border-t border-[#E3DDD1]">
                <button type="button" onclick="document.getElementById('buat-kasus-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Simpan Kasus</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tugaskan Petugas -->
<div id="tugaskan-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-md p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-[#E3DDD1]">
            <div>
                <span id="tugaskan-kode" class="text-[11px] font-mono font-black text-[#245640]">KAS-...</span>
                <h3 id="tugaskan-judul" class="text-base font-black text-[#122A1E] mt-0.5">Tugaskan Petugas</h3>
            </div>
            <button type="button" onclick="document.getElementById('tugaskan-modal').classList.add('hidden')" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        @php
            $firstPetugas = $petugasList->first();
        @endphp
        <form id="tugaskan-form" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Pilih Petugas Lapangan</label>
                <input type="hidden" name="petugas_id" id="tugaskan-petugas-input" value="{{ $firstPetugas?->id }}">
                <div class="relative">
                    <button type="button"
                            onclick="toggleClayFilter('tugaskan-petugas-menu', event)"
                            class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-2xl">
                        <span id="tugaskan-petugas-label" class="truncate">{{ $firstPetugas?->nama ?? '-- Pilih Petugas --' }}</span>
                        <svg id="tugaskan-petugas-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="tugaskan-petugas-menu"
                         data-clay-dropdown
                         data-clay-chevron="tugaskan-petugas-chevron"
                         class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] max-h-48 overflow-y-auto space-y-1">
                        @foreach ($petugasList as $p)
                            <button type="button"
                                    data-value="{{ $p->id }}"
                                    onclick="selectClayFormOption('tugaskan-petugas-input', 'tugaskan-petugas-label', 'tugaskan-petugas-menu', '{{ $p->id }}', @js($p->nama))"
                                    class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left {{ $firstPetugas && $firstPetugas->id === $p->id ? 'is-selected' : '' }}">
                                <span class="truncate">{{ $p->nama }}</span>
                                <span data-check class="text-[#1B4332] {{ $firstPetugas && $firstPetugas->id === $p->id ? '' : 'hidden' }}">✓</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Instruksi Penugasan</label>
                <textarea name="instruksi" rows="3" placeholder="Arahan teknis untuk petugas di lapangan..."
                          class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-3 text-xs font-medium text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30 resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2.5 pt-2 border-t border-[#E3DDD1]">
                <button type="button" onclick="document.getElementById('tugaskan-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Kirim Penugasan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openTugaskanModal(id, kode, judul) {
        document.getElementById('tugaskan-kode').textContent = kode;
        document.getElementById('tugaskan-judul').textContent = judul;
        document.getElementById('tugaskan-form').action = '/admin-rt/kasus/' + id + '/tugaskan';
        document.getElementById('tugaskan-modal').classList.remove('hidden');
    }
</script>
@endpush
@endsection
