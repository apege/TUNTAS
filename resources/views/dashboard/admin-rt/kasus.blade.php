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

                    <x-per-page-dropdown :per-page="$perPage ?? 10" id="kasus-rt-per-page" />
                </div>
            </div>

            @if ($kasusList->isNotEmpty())
                <!-- Desktop Table View -->
                <div class="hidden md:block overflow-x-auto no-scrollbar lg:overflow-visible mt-2">
                    <table class="w-full table-fixed text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E3DDD1] text-[11px] font-bold text-[#6B8074]">
                                <th class="w-[13%] py-3 pr-2 whitespace-nowrap">ID Kasus</th>
                                <th class="w-[24%] py-3 px-2">Judul &amp; Kategori</th>
                                <th class="w-[9%] py-3 px-2 whitespace-nowrap">Prioritas</th>
                                <th class="w-[14%] py-3 px-2 whitespace-nowrap">Petugas</th>
                                <th class="w-[9%] py-3 px-2 whitespace-nowrap">Laporan</th>
                                <th class="w-[18%] py-3 px-2 text-center whitespace-nowrap">Status</th>
                                <th class="w-[13%] py-3 px-2 text-center whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE7DC] text-xs">
                            @foreach ($kasusList as $kasus)
                                @php
                                    $activePenugasans = $kasus->penugasans
                                        ->whereIn('status', ['ditugaskan', 'diterima', 'dikerjakan', 'diproses'])
                                        ->filter(fn ($p) => $p->petugas !== null);
                                    $activePetugasIds = $activePenugasans->pluck('petugas_id')->unique()->values()->all();
                                    $petugasNames = $activePenugasans->map(fn ($p) => $p->petugas->nama)->unique()->values();
                                    $petugasSummary = $petugasNames->isEmpty()
                                        ? ($kasus->penugasans->last()?->petugas?->nama ?? 'Belum ditugaskan')
                                        : ($petugasNames->count() > 1 ? $petugasNames->first() . ' +' . ($petugasNames->count() - 1) : $petugasNames->first());
                                    $petugasFullTooltip = $petugasNames->isNotEmpty()
                                        ? $petugasNames->implode(', ')
                                        : ($kasus->penugasans->last()?->petugas?->nama ?? 'Belum ditugaskan');
                                $hasAssignedPetugas = $activePenugasans->isNotEmpty() || $kasus->penugasans->isNotEmpty();
                                $activeInstruksi = $activePenugasans->last()?->instruksi ?? ($kasus->penugasans->last()?->instruksi ?? '');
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
                                            <span class="block truncate">{{ $petugasSummary }}</span>
                                            <div class="hidden group-hover/tip:block absolute left-0 bottom-full mb-2 z-[1080] clay-dropdown-panel px-3 py-1.5 text-[11px] font-semibold text-[#122A1E] w-max max-w-[240px] whitespace-normal shadow-xl pointer-events-none">
                                                {{ $petugasFullTooltip }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-2 whitespace-nowrap text-[11px] font-bold text-[#142D21]">
                                        {{ $kasus->reports->count() }} laporan
                                    </td>
                                    <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                        @php
                                            $rowActions = match ($kasus->status) {
                                                'menunggu_konfirmasi' => [
                                                    'selesai' => 'Verifikasi Selesai',
                                                    'dibuka_kembali' => 'Buka Kembali',
                                                ],
                                                'selesai' => [
                                                    'dibuka_kembali' => 'Buka Kembali',
                                                ],
                                                default => [],
                                            };
                                        @endphp
                                        @if (empty($rowActions))
                                            <span class="w-full px-2.5 py-1.5 rounded-full text-[10px] font-extrabold inline-flex items-center justify-center {{ $kasus->status_badge['bg'] }} {{ $kasus->status_badge['text'] }}">
                                                {{ $kasus->status_label }}
                                            </span>
                                        @else
                                            <div class="relative w-full">
                                                <button type="button"
                                                        onclick="toggleClayFilter('kasus-row-status-{{ $kasus->id }}', event)"
                                                        class="w-full px-2.5 py-1.5 rounded-full text-[10px] font-extrabold inline-flex items-center justify-center gap-1 border border-white/80 shadow-[0_4px_10px_-2px_rgba(135,120,100,0.18),inset_1.5px_1.5px_3px_rgba(255,255,255,0.85),inset_-1.5px_-2px_4px_rgba(0,0,0,0.06)] cursor-pointer {{ $kasus->status_badge['bg'] }} {{ $kasus->status_badge['text'] }}">
                                                    <span class="truncate">{{ $kasus->status_label }}</span>
                                                    <svg class="w-3 h-3 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                                    </svg>
                                                </button>

                                                <div id="kasus-row-status-{{ $kasus->id }}"
                                                     data-clay-dropdown
                                                     class="clay-dropdown-panel hidden absolute left-0 mt-1.5 w-48 p-1.5 z-[1050] space-y-1 text-left">
                                                    @foreach ($rowActions as $stKey => $stLabel)
                                                        <form action="{{ route('admin-rt.kasus.update', $kasus) }}" method="POST">
                                                            @csrf
                                                            @method('PUT')
                                                            <input type="hidden" name="prioritas" value="{{ $kasus->prioritas }}">
                                                            <input type="hidden" name="status" value="{{ $stKey }}">
                                                            <button type="submit"
                                                                    class="clay-dropdown-option w-full px-3 py-1.5 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left">
                                                                <span>{{ $stLabel }}</span>
                                                            </button>
                                                        </form>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                        <button type="button"
                                                onclick="openTugaskanModal('{{ $kasus->id }}', @js($kasus->kode), @js($kasus->judul), @js($activePetugasIds), @js($activeInstruksi))"
                                                class="clay-btn-green px-2.5 xl:px-3 py-1.5 text-[10px] xl:text-[11px] font-bold text-white shadow-xs cursor-pointer">
                                            {{ $hasAssignedPetugas ? 'Atur Petugas' : 'Tugaskan' }}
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
                            $activePenugasans = $kasus->penugasans
                                ->whereIn('status', ['ditugaskan', 'diterima', 'dikerjakan', 'diproses'])
                                ->filter(fn ($p) => $p->petugas !== null);
                            $activePetugasIds = $activePenugasans->pluck('petugas_id')->unique()->values()->all();
                            $petugasNames = $activePenugasans->map(fn ($p) => $p->petugas->nama)->unique()->values();
                            $petugasSummary = $petugasNames->isEmpty()
                                ? ($kasus->penugasans->last()?->petugas?->nama ?? 'Belum ditugaskan')
                                : ($petugasNames->count() > 1 ? $petugasNames->first() . ' +' . ($petugasNames->count() - 1) : $petugasNames->first());
                            $hasAssignedPetugas = $activePenugasans->isNotEmpty() || $kasus->penugasans->isNotEmpty();
                            $activeInstruksi = $activePenugasans->last()?->instruksi ?? ($kasus->penugasans->last()?->instruksi ?? '');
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
                            <div>
                                <h4 class="text-xs font-extrabold text-[#122A1E] leading-snug">{{ $kasus->judul }}</h4>
                                <span class="inline-flex items-center gap-1.5 text-[11px] text-[#60776C] mt-1">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $kasus->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                    <span>{{ $kasus->kategori?->nama ?? 'Umum' }}</span>
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-[#60776C]">
                                <span class="truncate font-semibold text-[#3B5246]">
                                    {{ $petugasSummary }}
                                </span>
                                <span class="font-bold text-[#142D21] shrink-0">
                                    {{ $kasus->reports->count() }} laporan
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#E3DDD1]">
                                @php
                                    $mobileActions = match ($kasus->status) {
                                        'menunggu_konfirmasi' => [
                                            'selesai' => 'Verifikasi Selesai',
                                            'dibuka_kembali' => 'Buka Kembali',
                                        ],
                                        'selesai' => [
                                            'dibuka_kembali' => 'Buka Kembali',
                                        ],
                                        default => [],
                                    };
                                @endphp
                                @if (empty($mobileActions))
                                    <span class="px-3 py-1 rounded-full text-[10px] font-extrabold inline-flex items-center {{ $kasus->status_badge['bg'] }} {{ $kasus->status_badge['text'] }}">
                                        {{ $kasus->status_label }}
                                    </span>
                                @else
                                    <div class="relative">
                                        <button type="button"
                                                onclick="toggleClayFilter('kasus-mobile-status-{{ $kasus->id }}', event)"
                                                class="px-3 py-1 rounded-full text-[10px] font-extrabold inline-flex items-center gap-1 border border-white/80 shadow-[0_4px_10px_-2px_rgba(135,120,100,0.18),inset_1.5px_1.5px_3px_rgba(255,255,255,0.85),inset_-1.5px_-2px_4px_rgba(0,0,0,0.06)] cursor-pointer {{ $kasus->status_badge['bg'] }} {{ $kasus->status_badge['text'] }}">
                                            <span>{{ $kasus->status_label }}</span>
                                            <svg class="w-3 h-3 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>

                                        <div id="kasus-mobile-status-{{ $kasus->id }}"
                                             data-clay-dropdown
                                             class="clay-dropdown-panel hidden absolute left-0 mt-1.5 w-48 p-1.5 z-[1050] space-y-1 text-left">
                                            @foreach ($mobileActions as $stKey => $stLabel)
                                                <form action="{{ route('admin-rt.kasus.update', $kasus) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="prioritas" value="{{ $kasus->prioritas }}">
                                                    <input type="hidden" name="status" value="{{ $stKey }}">
                                                    <button type="submit"
                                                            class="clay-dropdown-option w-full px-3 py-1.5 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left">
                                                        <span>{{ $stLabel }}</span>
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <button type="button"
                                        onclick="openTugaskanModal('{{ $kasus->id }}', @js($kasus->kode), @js($kasus->judul), @js($activePetugasIds), @js($activeInstruksi))"
                                        class="clay-btn-green px-3 py-1.5 text-[10px] font-bold text-white shrink-0 cursor-pointer">
                                    {{ $hasAssignedPetugas ? 'Atur Petugas' : 'Tugaskan' }}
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
        @if ($kasusList->hasPages())
            <div class="pt-4 mt-4 border-t border-[#E3DDD1]">
                {{ $kasusList->links() }}
            </div>
        @endif
    </section>
</div>

<!-- Modal Buat Kasus Baru -->
<div id="buat-kasus-modal" class="hidden fixed inset-0 z-[1250] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-xl max-h-[90dvh] flex flex-col overflow-hidden shadow-2xl border border-white/95">
        <div class="px-5 sm:px-6 py-4 border-b border-[#E3DDD1] flex items-center justify-between gap-3 shrink-0">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Koordinasi Lapangan</span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">Buat Kasus Baru RT {{ $rtNomor }}</h3>
            </div>
            <button type="button" onclick="document.getElementById('buat-kasus-modal').classList.add('hidden')" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer shrink-0">✕</button>
        </div>

        @php
            $firstKat = $kategoris->first();
        @endphp
        <form action="{{ route('admin-rt.kasus.store') }}" method="POST" class="flex-1 min-h-0 flex flex-col">
            @csrf
            <div class="flex-1 overflow-y-auto custom-scrollbar p-5 sm:p-6 space-y-4">
                @if ($laporanSiapGabung->isNotEmpty())
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label for="rt-laporan-search" class="block text-xs font-extrabold text-[#142D21]">Ambil dari Laporan Warga (Opsional)</label>
                            <span class="text-[10px] font-bold text-[#60776C]">{{ $laporanSiapGabung->count() }} tersedia</span>
                        </div>
                        <div class="relative">
                            <div class="clay-select-trigger w-full flex items-center gap-2 px-3.5 py-2.5 rounded-2xl">
                                <svg class="w-4 h-4 text-[#6B8074] shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                                </svg>
                                <input type="text"
                                       id="rt-laporan-search"
                                       autocomplete="off"
                                       placeholder="Cari kode atau judul laporan warga..."
                                       onfocus="openKasusLaporanMenu('rt', event)"
                                       oninput="filterKasusLaporan('rt', this.value)"
                                       onclick="openKasusLaporanMenu('rt', event)"
                                       class="w-full min-w-0 bg-transparent border-0 p-0 text-xs font-bold text-[#142D21] placeholder:text-[#798D82] focus:outline-none">
                                <button type="button"
                                        onclick="toggleClayFilter('rt-laporan-menu', event)"
                                        class="text-[#52665B] shrink-0 cursor-pointer"
                                        aria-label="Buka daftar laporan">
                                    <svg id="rt-laporan-chevron" class="w-4 h-4 transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                            </div>
                            <div id="rt-laporan-menu"
                                 data-clay-dropdown
                                 data-clay-chevron="rt-laporan-chevron"
                                 onclick="event.stopPropagation()"
                                 class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1070] max-h-56 overflow-y-auto custom-scrollbar space-y-1">
                                @foreach ($laporanSiapGabung as $lap)
                                    <label data-laporan-item="rt"
                                           data-search="{{ mb_strtolower($lap->kode . ' ' . $lap->judul . ' ' . ($lap->lokasi_detail ?? '') . ' ' . ($lap->kategori?->nama ?? '')) }}"
                                           class="clay-dropdown-option w-full px-3 py-2 flex items-center gap-2.5 text-xs text-[#142D21] cursor-pointer">
                                        <input type="checkbox"
                                               name="laporan_ids[]"
                                               value="{{ $lap->id }}"
                                               data-report-autofill="rt"
                                               data-kode="{{ $lap->kode }}"
                                               data-judul="{{ $lap->judul }}"
                                               data-kategori-id="{{ $lap->kategori_id }}"
                                               data-kategori-nama="{{ $lap->kategori?->nama ?? '' }}"
                                               data-urgensi="{{ $lap->urgensi ?? 'sedang' }}"
                                               data-lokasi="{{ $lap->lokasi_detail ?? '' }}"
                                               data-uraian="{{ $lap->uraian ?? '' }}"
                                               onchange="autoFillKasusFromReports('rt')"
                                               class="w-4 h-4 accent-[#1B4332] shrink-0">
                                        <span class="font-mono text-[10px] font-black text-[#1E3A2B] bg-[#EFECE5] px-1.5 py-0.5 rounded shrink-0">{{ $lap->kode }}</span>
                                        <span class="font-semibold truncate flex-1">{{ $lap->judul }}</span>
                                    </label>
                                @endforeach
                                <p id="rt-laporan-empty" class="hidden px-3 py-2 text-xs text-[#6B8074]">Laporan tidak ditemukan.</p>
                            </div>
                        </div>
                        <div id="rt-laporan-chips" class="hidden flex-wrap gap-1.5 mt-2"></div>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Judul Kasus</label>
                    <input type="text" name="judul" id="rt-kasus-judul-input" required
                           oninput="this.dataset.userEdited = this.value.trim() !== '' ? '1' : ''"
                           placeholder="Contoh: Pembersihan Saluran Air Gang Melati"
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
                    <textarea name="deskripsi" id="rt-kasus-deskripsi-input" rows="3" required
                              oninput="this.dataset.userEdited = this.value.trim() !== '' ? '1' : ''"
                              placeholder="Jelaskan rencana penanganan kasus..."
                              class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-3 text-xs font-medium text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30 resize-none"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pb-1">
                    <!-- Multi-Select Searchable Dropdown: Tugaskan Petugas -->
                    <div>
                        <label for="rt-kasus-petugas-search" class="block text-xs font-extrabold text-[#142D21] mb-1.5">Tugaskan Petugas (Opsional)</label>
                        <div class="relative">
                            <div class="clay-select-trigger w-full flex items-center gap-2 px-3.5 py-2.5 rounded-2xl">
                                <svg class="w-4 h-4 text-[#6B8074] shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                                </svg>
                                <input type="text"
                                       id="rt-kasus-petugas-search"
                                       autocomplete="off"
                                       placeholder="Cari nama petugas (bisa > 1)..."
                                       onfocus="openPetugasSearchMenu('rt-kasus-petugas', event)"
                                       oninput="filterPetugasSearch('rt-kasus-petugas', this.value)"
                                       onclick="openPetugasSearchMenu('rt-kasus-petugas', event)"
                                       class="w-full min-w-0 bg-transparent border-0 p-0 text-xs font-bold text-[#142D21] placeholder:text-[#798D82] focus:outline-none">
                                <button type="button"
                                        onclick="toggleClayFilter('kasus-modal-petugas-menu', event)"
                                        class="text-[#52665B] shrink-0 cursor-pointer"
                                        aria-label="Buka daftar petugas">
                                    <svg id="kasus-modal-petugas-chevron" class="w-4 h-4 transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                            </div>
                            <div id="kasus-modal-petugas-menu"
                                 data-clay-dropdown
                                 data-clay-chevron="kasus-modal-petugas-chevron"
                                 onclick="event.stopPropagation()"
                                 class="clay-dropdown-panel hidden absolute left-0 right-0 bottom-full mb-2 p-2 z-[1060] max-h-48 overflow-y-auto custom-scrollbar space-y-1">
                                @foreach ($petugasList as $p)
                                    <label data-petugas-item="rt-kasus-petugas"
                                           data-search="{{ mb_strtolower($p->nama) }}"
                                           class="clay-dropdown-option w-full px-3 py-2 flex items-center gap-2.5 text-xs font-semibold text-[#142D21] cursor-pointer">
                                        <input type="checkbox"
                                               name="petugas_ids[]"
                                               value="{{ $p->id }}"
                                               data-petugas-check="rt-kasus-petugas"
                                               data-nama="{{ $p->nama }}"
                                               onchange="syncPetugasChips('rt-kasus-petugas')"
                                               class="w-4 h-4 accent-[#1B4332] shrink-0">
                                        <span class="truncate flex-1">{{ $p->nama }}</span>
                                    </label>
                                @endforeach
                                <p id="rt-kasus-petugas-empty" class="hidden px-3 py-2 text-xs text-[#6B8074]">Petugas tidak ditemukan.</p>
                            </div>
                        </div>
                        <div id="rt-kasus-petugas-chips" class="hidden flex-wrap gap-1.5 mt-2"></div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Target Selesai (Opsional)</label>
                        <x-clay-datepicker name="target_selesai" placeholder="Pilih tanggal target..." />
                    </div>
                </div>
            </div>

            <div class="px-5 sm:px-6 py-3.5 border-t border-[#E3DDD1] flex items-center justify-end gap-2.5 shrink-0">
                <button type="button" onclick="document.getElementById('buat-kasus-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Simpan Kasus</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tugaskan Petugas -->
<div id="tugaskan-modal" class="hidden fixed inset-0 z-[1200] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-md p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-[#E3DDD1]">
            <div>
                <span id="tugaskan-kode" class="text-[11px] font-mono font-black text-[#245640]">KAS-...</span>
                <h3 id="tugaskan-judul" class="text-base font-black text-[#122A1E] mt-0.5">Tugaskan Petugas</h3>
            </div>
            <button type="button" onclick="document.getElementById('tugaskan-modal').classList.add('hidden')" class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        @php
            $firstPetugas = $petugasList->first();
        @endphp
        <form id="tugaskan-form" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label for="rt-tugaskan-petugas-search" class="block text-xs font-extrabold text-[#142D21] mb-1.5">Pilih Petugas Lapangan (Bisa &gt; 1)</label>
                <div class="relative">
                    <div class="clay-select-trigger w-full flex items-center gap-2 px-3.5 py-2.5 rounded-2xl">
                        <svg class="w-4 h-4 text-[#6B8074] shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                        <input type="text"
                               id="rt-tugaskan-petugas-search"
                               autocomplete="off"
                               placeholder="Cari nama petugas..."
                               onfocus="openPetugasSearchMenu('rt-tugaskan-petugas', event)"
                               oninput="filterPetugasSearch('rt-tugaskan-petugas', this.value)"
                               onclick="openPetugasSearchMenu('rt-tugaskan-petugas', event)"
                               class="w-full min-w-0 bg-transparent border-0 p-0 text-xs font-bold text-[#142D21] placeholder:text-[#798D82] focus:outline-none">
                        <button type="button"
                                onclick="toggleClayFilter('tugaskan-petugas-menu', event)"
                                class="text-[#52665B] shrink-0 cursor-pointer"
                                aria-label="Buka daftar petugas">
                            <svg id="tugaskan-petugas-chevron" class="w-4 h-4 transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                    </div>
                    <div id="tugaskan-petugas-menu"
                         data-clay-dropdown
                         data-clay-chevron="tugaskan-petugas-chevron"
                         onclick="event.stopPropagation()"
                         class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] max-h-48 overflow-y-auto custom-scrollbar space-y-1">
                        @foreach ($petugasList as $p)
                            <label data-petugas-item="rt-tugaskan-petugas"
                                   data-search="{{ mb_strtolower($p->nama) }}"
                                   class="clay-dropdown-option w-full px-3 py-2 flex items-center gap-2.5 text-xs font-semibold text-[#142D21] cursor-pointer">
                                <input type="checkbox"
                                       name="petugas_ids[]"
                                       value="{{ $p->id }}"
                                       data-petugas-check="rt-tugaskan-petugas"
                                       data-nama="{{ $p->nama }}"
                                       onchange="syncPetugasChips('rt-tugaskan-petugas')"
                                       class="w-4 h-4 accent-[#1B4332] shrink-0">
                                <span class="truncate flex-1">{{ $p->nama }}</span>
                            </label>
                        @endforeach
                        <p id="rt-tugaskan-petugas-empty" class="hidden px-3 py-2 text-xs text-[#6B8074]">Petugas tidak ditemukan.</p>
                    </div>
                </div>
                <div id="rt-tugaskan-petugas-chips" class="hidden flex-wrap gap-1.5 mt-2"></div>
                <p id="rt-tugaskan-petugas-error" class="hidden text-[11px] font-bold text-[#991B1B] mt-1">Pilih minimal satu petugas lapangan.</p>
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
    function openPetugasSearchMenu(prefix, event) {
        if (event) event.stopPropagation();
        const menuId = prefix.includes('tugaskan') ? 'tugaskan-petugas-menu' : 'kasus-modal-petugas-menu';
        const menu = document.getElementById(menuId);
        const chevronId = menu?.getAttribute('data-clay-chevron');
        if (menu) menu.classList.remove('hidden');
        if (chevronId) document.getElementById(chevronId)?.classList.add('rotate-180');
    }

    function filterPetugasSearch(prefix, query) {
        openPetugasSearchMenu(prefix);
        const needle = (query || '').trim().toLowerCase();
        const items = document.querySelectorAll('[data-petugas-item="' + prefix + '"]');
        let visible = 0;
        items.forEach(item => {
            const haystack = item.getAttribute('data-search') || '';
            const match = needle === '' || haystack.includes(needle);
            item.classList.toggle('hidden', !match);
            if (match) visible++;
        });
        const emptyEl = document.getElementById(prefix + '-empty');
        if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0 || items.length === 0);
    }

    function syncPetugasChips(prefix) {
        const checked = Array.from(document.querySelectorAll('input[data-petugas-check="' + prefix + '"]:checked'));
        const chipsWrap = document.getElementById(prefix + '-chips');
        const errEl = document.getElementById(prefix + '-error');
        if (errEl && checked.length > 0) errEl.classList.add('hidden');
        if (!chipsWrap) return;
        chipsWrap.innerHTML = '';
        chipsWrap.classList.toggle('hidden', checked.length === 0);
        chipsWrap.classList.toggle('flex', checked.length > 0);
        checked.forEach(cb => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'clay-pill px-2.5 py-1 text-[10px] font-bold text-[#1B4332] inline-flex items-center gap-1.5 cursor-pointer';
            chip.textContent = (cb.dataset.nama || 'Petugas') + ' ✕';
            chip.onclick = function () {
                cb.checked = false;
                syncPetugasChips(prefix);
            };
            chipsWrap.appendChild(chip);
        });
    }

    function openKasusLaporanMenu(prefix, event) {
        if (event) event.stopPropagation();
        const menu = document.getElementById(prefix + '-laporan-menu');
        const chevron = document.getElementById(prefix + '-laporan-chevron');
        if (menu) menu.classList.remove('hidden');
        if (chevron) chevron.classList.add('rotate-180');
    }

    function filterKasusLaporan(prefix, query) {
        openKasusLaporanMenu(prefix);
        const needle = (query || '').trim().toLowerCase();
        const items = document.querySelectorAll('[data-laporan-item="' + prefix + '"]');
        let visible = 0;
        items.forEach(item => {
            const haystack = item.getAttribute('data-search') || '';
            const match = needle === '' || haystack.includes(needle);
            item.classList.toggle('hidden', !match);
            if (match) visible++;
        });
        const emptyEl = document.getElementById(prefix + '-laporan-empty');
        if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0 || items.length === 0);
    }

    function autoFillKasusFromReports(prefix) {
        const checked = Array.from(document.querySelectorAll('input[data-report-autofill="' + prefix + '"]:checked'));
        const judulEl = document.getElementById(prefix + '-kasus-judul-input');
        const deskripsiEl = document.getElementById(prefix + '-kasus-deskripsi-input');
        const chipsWrap = document.getElementById(prefix + '-laporan-chips');

        if (chipsWrap) {
            chipsWrap.innerHTML = '';
            chipsWrap.classList.toggle('hidden', checked.length === 0);
            chipsWrap.classList.toggle('flex', checked.length > 0);
            checked.forEach(cb => {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'clay-pill px-2.5 py-1 text-[10px] font-bold text-[#1B4332] inline-flex items-center gap-1.5 cursor-pointer';
                chip.textContent = (cb.dataset.kode || 'Laporan') + ' ✕';
                chip.onclick = function () {
                    cb.checked = false;
                    autoFillKasusFromReports(prefix);
                };
                chipsWrap.appendChild(chip);
            });
        }

        if (checked.length === 0) {
            if (judulEl && !judulEl.dataset.userEdited) judulEl.value = '';
            if (deskripsiEl && !deskripsiEl.dataset.userEdited) deskripsiEl.value = '';
            return;
        }

        const first = checked[0];
        if (judulEl && !judulEl.dataset.userEdited) {
            judulEl.value = checked.length === 1
                ? 'Penanganan ' + (first.dataset.judul || '')
                : 'Penanganan ' + checked.length + ' Laporan: ' + (first.dataset.judul || '');
        }

        if (deskripsiEl && !deskripsiEl.dataset.userEdited) {
            deskripsiEl.value = checked.map(cb => {
                const lok = cb.dataset.lokasi ? 'Lokasi: ' + cb.dataset.lokasi + '. ' : '';
                return lok + (cb.dataset.uraian || cb.dataset.judul || '');
            }).join('\n');
        }

        if (first.dataset.kategoriId && first.dataset.kategoriNama) {
            selectClayFormOption('kasus-kategori-input', 'kasus-kategori-label', 'kasus-modal-kategori-menu', first.dataset.kategoriId, first.dataset.kategoriNama);
        }

        const rank = { rendah: 1, sedang: 2, tinggi: 3, darurat: 4, mendesak: 4 };
        const labelMap = { rendah: 'Rendah', sedang: 'Sedang', tinggi: 'Tinggi', mendesak: 'Mendesak' };
        let bestKey = 'sedang';
        let bestScore = 0;
        checked.forEach(cb => {
            const u = cb.dataset.urgensi || 'sedang';
            const mapped = u === 'darurat' ? 'mendesak' : u;
            if ((rank[u] || 2) > bestScore) {
                bestScore = rank[u] || 2;
                bestKey = labelMap[mapped] ? mapped : 'sedang';
            }
        });
        selectClayFormOption('kasus-prioritas-input', 'kasus-prioritas-label', 'kasus-modal-prioritas-menu', bestKey, labelMap[bestKey]);
    }

    function openTugaskanModal(id, kode, judul, activePetugasIds, activeInstruksi) {
        document.getElementById('tugaskan-kode').textContent = kode;
        document.getElementById('tugaskan-judul').textContent = judul;
        document.getElementById('tugaskan-form').action = '/admin-rt/kasus/' + id + '/tugaskan';

        const instruksiEl = document.querySelector('#tugaskan-form textarea[name="instruksi"]');
        if (instruksiEl) instruksiEl.value = activeInstruksi || '';

        const searchEl = document.getElementById('rt-tugaskan-petugas-search');
        if (searchEl) searchEl.value = '';
        filterPetugasSearch('rt-tugaskan-petugas', '');
        document.getElementById('tugaskan-petugas-menu')?.classList.add('hidden');
        document.getElementById('tugaskan-petugas-chevron')?.classList.remove('rotate-180');

        const selectedSet = new Set((activePetugasIds || []).map(String));
        document.querySelectorAll('input[data-petugas-check="rt-tugaskan-petugas"]').forEach(cb => {
            cb.checked = selectedSet.has(String(cb.value));
        });
        syncPetugasChips('rt-tugaskan-petugas');
        document.getElementById('rt-tugaskan-petugas-error')?.classList.add('hidden');
        document.getElementById('tugaskan-modal').classList.remove('hidden');
    }

    document.getElementById('tugaskan-form')?.addEventListener('submit', function (e) {
        const anyChecked = document.querySelectorAll('input[data-petugas-check="rt-tugaskan-petugas"]:checked').length > 0;
        if (!anyChecked) {
            e.preventDefault();
            document.getElementById('rt-tugaskan-petugas-error')?.classList.remove('hidden');
        }
    });
</script>
@endpush
@endsection
