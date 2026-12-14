@extends('layouts.admin-rt')

@section('header-title', 'Laporan Masuk')
@section('search-action', route('admin-rt.laporan.index'))
@section('search-placeholder', 'Cari laporan atau lokasi...')

@section('admin-rt-content')
<div class="space-y-5 xl:space-y-6">

    <!-- ================= 4 STAT CARDS ================= -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5" aria-label="Ringkasan Laporan Masuk">
        <!-- Card 1: Total Laporan -->
        <a href="{{ route('admin-rt.laporan.index') }}"
           class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between transition-transform hover:-translate-y-0.5">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-mint w-11 h-11 text-[#1B4332] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['total'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Total Laporan</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Seluruh laporan yang diterima</p>
            </div>
        </a>

        <!-- Card 2: Perlu Verifikasi -->
        <a href="{{ route('admin-rt.laporan.index', ['status' => 'baru']) }}"
           class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between transition-transform hover:-translate-y-0.5">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-blue w-11 h-11 text-[#1D4ED8] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['perlu_verifikasi'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Perlu Verifikasi</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Menunggu pemeriksaan admin RT</p>
            </div>
        </a>

        <!-- Card 3: Sedang Ditangani -->
        <a href="{{ route('admin-rt.laporan.index', ['status' => 'ditangani']) }}"
           class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between transition-transform hover:-translate-y-0.5">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-amber w-11 h-11 text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['sedang_ditangani'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Sedang Ditangani</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Laporan yang telah ditindaklanjuti</p>
            </div>
        </a>

        <!-- Card 4: Laporan Selesai -->
        <a href="{{ route('admin-rt.laporan.index', ['status' => 'selesai']) }}"
           class="clay-card-stat p-4 sm:p-5 flex flex-col justify-between transition-transform hover:-translate-y-0.5">
            <div class="flex items-center gap-3.5">
                <div class="clay-icon-emerald w-11 h-11 text-[#15803D] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-2xl sm:text-3xl font-black text-[#142D21] leading-none">
                    {{ $stats['selesai'] ?? 0 }}
                </span>
            </div>
            <div class="mt-3.5">
                <h3 class="font-bold text-xs sm:text-sm text-[#183627] truncate">Laporan Selesai</h3>
                <p class="text-[11px] text-[#6A7F73] mt-0.5 truncate">Permasalahan sudah ditangani</p>
            </div>
        </a>
    </section>

    <!-- ================= MAIN TABLE CARD: DAFTAR LAPORAN WARGA ================= -->
    <section class="clay-card-content p-5 sm:p-6 flex flex-col justify-between min-h-[440px]">
        <div>
            <!-- Card Header & 3 Filter Dropdowns -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-[#E3DDD1]">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Suara Warga, Aksi Bersama
                    </span>
                    <div class="flex items-center gap-2.5 mt-0.5">
                        <h3 class="text-base sm:text-lg font-black text-[#122A1E]">Daftar Laporan Warga</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#E8F1EC] text-[#1B4332] text-xs font-extrabold">
                            {{ $laporans->total() }}
                        </span>
                    </div>
                </div>

                <!-- 3 Custom Clay Dropdown Filters (Kategori, Status, Urutan) -->
                @php
                    $selectedKatObj = $activeKategori !== 'semua' ? $kategoris->firstWhere('id', $activeKategori) : null;
                    $activeKategoriLabel = $selectedKatObj?->nama ?? 'Semua Kategori';

                    $statusLabels = [
                        'semua' => 'Semua Status',
                        'baru' => 'Perlu Verifikasi',
                        'ditangani' => 'Sedang Ditangani',
                        'selesai' => 'Selesai',
                        'ditolak' => 'Ditolak',
                    ];
                    $activeStatusLabel = $statusLabels[$activeStatus] ?? 'Semua Status';

                    $sortLabels = [
                        'terbaru' => 'Terbaru',
                        'terlama' => 'Terlama',
                        'urgensi' => 'Urgensi Tertinggi',
                    ];
                    $activeSortLabel = $sortLabels[$sort ?? 'terbaru'] ?? 'Terbaru';
                @endphp

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 w-full lg:w-auto">
                    <!-- Custom Dropdown: Kategori -->
                    <div class="relative col-span-2 sm:col-span-1">
                        <button type="button"
                                onclick="toggleClayFilter('lap-filter-kategori-menu', event)"
                                class="clay-select-trigger w-full sm:w-auto px-3.5 py-2 flex items-center justify-between gap-2 text-xs font-bold text-[#142D21]">
                            @if ($selectedKatObj)
                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $selectedKatObj->warna_peta ?? '#2D6A4F' }}"></span>
                            @endif
                            <span>{{ $activeKategoriLabel }}</span>
                            <svg id="lap-filter-kategori-chevron" class="w-3.5 h-3.5 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="lap-filter-kategori-menu"
                             data-clay-dropdown
                             data-clay-chevron="lap-filter-kategori-chevron"
                             class="clay-dropdown-panel hidden absolute left-0 sm:left-auto sm:right-0 mt-2 w-56 max-w-[calc(100vw-1.5rem)] p-2 z-[1050] space-y-1">
                            <a href="{{ route('admin-rt.laporan.index', array_filter(['status' => $activeStatus !== 'semua' ? $activeStatus : null, 'sort' => ($sort ?? 'terbaru') !== 'terbaru' ? $sort : null, 'q' => $search !== '' ? $search : null])) }}"
                               class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-bold text-[#142D21] {{ $activeKategori === 'semua' ? 'is-selected' : '' }}">
                                <span>Semua Kategori</span>
                                @if ($activeKategori === 'semua')
                                    <span class="text-[#1B4332]">✓</span>
                                @endif
                            </a>
                            @foreach ($kategoris as $kat)
                                <a href="{{ route('admin-rt.laporan.index', array_filter(['kategori' => $kat->id, 'status' => $activeStatus !== 'semua' ? $activeStatus : null, 'sort' => ($sort ?? 'terbaru') !== 'terbaru' ? $sort : null, 'q' => $search !== '' ? $search : null])) }}"
                                   class="clay-dropdown-option px-3 py-2 flex items-center justify-between gap-2 text-xs font-semibold text-[#142D21] {{ $activeKategori === $kat->id ? 'is-selected' : '' }}">
                                    <span class="flex items-center gap-2 truncate">
                                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $kat->warna_peta ?? '#2D6A4F' }}"></span>
                                        <span class="truncate">{{ $kat->nama }}</span>
                                    </span>
                                    @if ($activeKategori === $kat->id)
                                        <span class="text-[#1B4332] shrink-0">✓</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Custom Dropdown: Status -->
                    <div class="relative">
                        <button type="button"
                                onclick="toggleClayFilter('lap-filter-status-menu', event)"
                                class="clay-select-trigger w-full sm:w-auto px-3.5 py-2 flex items-center justify-between gap-2 text-xs font-bold text-[#142D21]">
                            <span>{{ $activeStatusLabel }}</span>
                            <svg id="lap-filter-status-chevron" class="w-3.5 h-3.5 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="lap-filter-status-menu"
                             data-clay-dropdown
                             data-clay-chevron="lap-filter-status-chevron"
                             class="clay-dropdown-panel hidden absolute left-0 sm:left-auto sm:right-0 mt-2 w-52 max-w-[calc(100vw-1.5rem)] p-2 z-[1050] space-y-1">
                            @foreach ($statusLabels as $sKey => $sLabel)
                                <a href="{{ route('admin-rt.laporan.index', array_filter(['kategori' => $activeKategori !== 'semua' ? $activeKategori : null, 'status' => $sKey !== 'semua' ? $sKey : null, 'sort' => ($sort ?? 'terbaru') !== 'terbaru' ? $sort : null, 'q' => $search !== '' ? $search : null])) }}"
                                   class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] {{ $activeStatus === $sKey ? 'is-selected' : '' }}">
                                    <span>{{ $sLabel }}</span>
                                    @if ($activeStatus === $sKey)
                                        <span class="text-[#1B4332]">✓</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Custom Dropdown: Urutan -->
                    <div class="relative">
                        <button type="button"
                                onclick="toggleClayFilter('lap-filter-sort-menu', event)"
                                class="clay-select-trigger w-full sm:w-auto px-3.5 py-2 flex items-center justify-between gap-2 text-xs font-bold text-[#142D21]">
                            <span>{{ $activeSortLabel }}</span>
                            <svg id="lap-filter-sort-chevron" class="w-3.5 h-3.5 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="lap-filter-sort-menu"
                             data-clay-dropdown
                             data-clay-chevron="lap-filter-sort-chevron"
                             class="clay-dropdown-panel hidden absolute right-0 mt-2 w-48 max-w-[calc(100vw-1.5rem)] p-2 z-[1050] space-y-1">
                            @foreach ($sortLabels as $sortKey => $sortLabel)
                                <a href="{{ route('admin-rt.laporan.index', array_filter(['kategori' => $activeKategori !== 'semua' ? $activeKategori : null, 'status' => $activeStatus !== 'semua' ? $activeStatus : null, 'sort' => $sortKey !== 'terbaru' ? $sortKey : null, 'q' => $search !== '' ? $search : null])) }}"
                                   class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] {{ ($sort ?? 'terbaru') === $sortKey ? 'is-selected' : '' }}">
                                    <span>{{ $sortLabel }}</span>
                                    @if (($sort ?? 'terbaru') === $sortKey)
                                        <span class="text-[#1B4332]">✓</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @if ($laporans->isNotEmpty())
                <!-- Desktop Table View -->
                <div class="hidden md:block overflow-x-auto lg:overflow-visible mt-2">
                    <table class="w-full table-fixed text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E3DDD1] text-[11px] font-bold text-[#6B8074]">
                                <th class="w-[13%] py-3 pr-2 whitespace-nowrap">ID Laporan</th>
                                <th class="w-[23%] py-3 px-2">Judul &amp; Pelapor</th>
                                <th class="w-[15%] py-3 px-2 whitespace-nowrap">Kategori</th>
                                <th class="w-[15%] py-3 px-2 whitespace-nowrap">Lokasi</th>
                                <th class="w-[12%] py-3 px-2 whitespace-nowrap">Tanggal</th>
                                <th class="w-[16%] py-3 px-2 whitespace-nowrap">Status</th>
                                <th class="w-[6%] py-3 pl-2 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE7DC] text-xs">
                            @foreach ($laporans as $lap)
                                <tr class="hover:bg-[#F7F4ED]/70 transition-colors">
                                    <td class="py-3.5 pr-2 whitespace-nowrap">
                                        <span class="font-mono text-[10px] font-black text-[#1E3A2B] bg-[#EFECE5] px-1.5 py-1 rounded-md border border-white/70 inline-block max-w-full truncate">
                                            {{ $lap->kode }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-2">
                                        <div class="group/tip relative">
                                            <p class="font-extrabold text-[#122A1E] truncate">{{ $lap->judul }}</p>
                                            <p class="text-[11px] text-[#60776C] truncate mt-0.5">{{ $lap->pelapor?->nama ?? 'Warga' }}</p>
                                            <div class="hidden group-hover/tip:block absolute left-0 bottom-full mb-2 z-[1080] clay-dropdown-panel px-3 py-2 text-[11px] text-[#122A1E] w-max max-w-[280px] whitespace-normal shadow-xl pointer-events-none">
                                                <span class="block font-extrabold leading-snug">{{ $lap->judul }}</span>
                                                <span class="block text-[10px] text-[#60776C] mt-0.5">Pelapor: {{ $lap->pelapor?->nama ?? 'Warga' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-2">
                                        <div class="group/tip relative">
                                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#3B5246] max-w-full">
                                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $lap->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                                <span class="truncate">{{ $lap->kategori?->nama ?? 'Umum' }}</span>
                                            </span>
                                            <div class="hidden group-hover/tip:block absolute left-0 bottom-full mb-2 z-[1080] clay-dropdown-panel px-3 py-1.5 text-[11px] font-bold text-[#122A1E] w-max max-w-[220px] whitespace-normal shadow-xl pointer-events-none">
                                                {{ $lap->kategori?->nama ?? 'Umum' }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-2">
                                        <div class="group/tip relative">
                                            <span class="block text-[11px] text-[#4E6457] truncate">{{ $lap->lokasi_detail }}</span>
                                            <div class="hidden group-hover/tip:block absolute left-0 bottom-full mb-2 z-[1080] clay-dropdown-panel px-3 py-1.5 text-[11px] font-semibold text-[#122A1E] w-max max-w-[250px] whitespace-normal shadow-xl pointer-events-none">
                                                {{ $lap->lokasi_detail }}{{ $lap->blok ? ' (' . $lap->blok . ')' : '' }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-2 whitespace-nowrap text-[11px] text-[#60776C]">
                                        <span class="block font-semibold text-[#3B5246]">{{ $lap->created_at->locale('id')->isoFormat('D MMM Y') }}</span>
                                        <span class="block text-[10px]">{{ $lap->created_at->format('H:i') }} WIB</span>
                                    </td>
                                    <td class="py-3.5 px-2 whitespace-nowrap">
                                        <span class="inline-flex items-center justify-center w-full px-2.5 py-1.5 rounded-full text-[10px] font-extrabold text-center border border-white/80 shadow-[0_4px_10px_-2px_rgba(135,120,100,0.18),inset_1.5px_1.5px_3px_rgba(255,255,255,0.85),inset_-1.5px_-2px_4px_rgba(0,0,0,0.06)] {{ $lap->status_badge['bg'] }} {{ $lap->status_badge['text'] }}">
                                            <span>{{ $lap->status_label }}</span>
                                        </span>
                                    </td>
                                    <td class="py-3.5 pl-2 text-right whitespace-nowrap">
                                        <div class="relative inline-block text-left">
                                            <button type="button"
                                                    onclick="toggleClayFilter('aksi-lap-menu-{{ $lap->id }}', event)"
                                                    class="clay-pill w-8 h-8 inline-flex items-center justify-center text-[#1B4332] hover:text-[#245640]"
                                                    aria-label="Menu Aksi">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                    <circle cx="5" cy="12" r="2" />
                                                    <circle cx="12" cy="12" r="2" />
                                                    <circle cx="19" cy="12" r="2" />
                                                </svg>
                                            </button>

                                            <div id="aksi-lap-menu-{{ $lap->id }}"
                                                 data-clay-dropdown
                                                 class="clay-dropdown-panel hidden absolute right-0 mt-1.5 w-48 p-1.5 z-[1050] space-y-1 text-left">
                                                <button type="button"
                                                        onclick="closeAllAdminRtDropdowns(); openDetailModal({{ Js::from([
                                                            'kode' => $lap->kode,
                                                            'judul' => $lap->judul,
                                                            'uraian' => $lap->uraian,
                                                            'pelapor' => $lap->pelapor?->nama ?? 'Warga',
                                                            'kategori' => $lap->kategori?->nama ?? 'Umum',
                                                            'lokasi' => $lap->lokasi_detail . ($lap->blok ? ' (' . $lap->blok . ')' : ''),
                                                            'urgensi' => ucfirst($lap->urgensi),
                                                            'dampak' => ucfirst($lap->dampak),
                                                            'status' => $lap->status_label,
                                                            'tanggal' => $lap->created_at->locale('id')->isoFormat('dddd, D MMMM Y HH:mm'),
                                                        ]) }})"
                                                        class="clay-dropdown-option w-full px-3 py-2 flex items-center gap-2 text-xs font-bold text-[#142D21] text-left">
                                                    <span>Lihat Detail</span>
                                                </button>

                                                @if ($lap->status_penerimaan === 'baru')
                                                    <button type="button"
                                                            onclick="closeAllAdminRtDropdowns(); openVerifikasiModal('{{ $lap->id }}', @js($lap->kode), @js($lap->judul))"
                                                            class="clay-dropdown-option w-full px-3 py-2 flex items-center gap-2 text-xs font-extrabold text-[#1B4332] text-left">
                                                        <span>Verifikasi Laporan</span>
                                                    </button>
                                                @elseif ($lap->kasus)
                                                    <a href="{{ route('admin-rt.kasus.index', ['q' => $lap->kasus->kode]) }}"
                                                       class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-bold text-[#245640]">
                                                        <span>Lihat Kasus</span>
                                                        <span class="font-mono text-[10px]">{{ $lap->kasus->kode }}</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="md:hidden space-y-3 mt-4">
                    @foreach ($laporans as $lap)
                        <div class="clay-item-card p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[10px] font-black text-[#1E3A2B] bg-[#EFECE5] px-2 py-0.5 rounded-md">
                                    {{ $lap->kode }}
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $lap->status_badge['bg'] }} {{ $lap->status_badge['text'] }}">
                                    <span>{{ $lap->status_label }}</span>
                                </span>
                            </div>
                            <h4 class="text-xs font-extrabold text-[#122A1E]">{{ $lap->judul }}</h4>
                            <p class="text-[11px] text-[#60776C]">{{ $lap->pelapor?->nama ?? 'Warga' }} • {{ $lap->lokasi_detail }}</p>
                            <div class="flex items-center justify-between pt-2 border-t border-[#E3DDD1]">
                                <span class="text-[10px] text-[#6A7F73]">{{ $lap->created_at->locale('id')->diffForHumans() }}</span>
                                <div class="flex items-center gap-1.5">
                                    @if ($lap->status_penerimaan === 'baru')
                                        <button type="button"
                                                onclick="openVerifikasiModal('{{ $lap->id }}', @js($lap->kode), @js($lap->judul))"
                                                class="clay-btn-green px-3 py-1 text-[10px] font-bold text-white">
                                            Verifikasi
                                        </button>
                                    @endif
                                </div>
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
                    <a href="{{ route('admin-rt.laporan.index') }}"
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
                Menampilkan {{ $laporans->count() }} dari {{ $laporans->total() }} laporan
            </span>

            <div class="flex items-center justify-between sm:justify-end gap-2 w-full sm:w-auto">
                @if ($laporans->onFirstPage())
                    <span class="clay-pill px-3.5 py-1.5 text-xs font-bold text-[#9BA9A1] opacity-70 cursor-not-allowed">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $laporans->previousPageUrl() }}" class="clay-pill px-3.5 py-1.5 text-xs font-bold text-[#1B4332] hover:text-[#245640]">
                        Sebelumnya
                    </a>
                @endif

                <span class="px-2.5 py-1 text-xs font-extrabold text-[#142D21]">
                    {{ $laporans->currentPage() }} / {{ max($laporans->lastPage(), 1) }}
                </span>

                @if ($laporans->hasMorePages())
                    <a href="{{ $laporans->nextPageUrl() }}" class="clay-pill px-3.5 py-1.5 text-xs font-bold text-[#1B4332] hover:text-[#245640]">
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

<!-- Modal Detail Laporan -->
<div id="detail-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#E3DDD1]">
            <div>
                <span id="detail-kode" class="text-[11px] font-mono font-black text-[#245640]">LAP-...</span>
                <h3 id="detail-judul" class="text-base font-black text-[#122A1E] mt-0.5">Detail Laporan</h3>
            </div>
            <button type="button" onclick="document.getElementById('detail-modal').classList.add('hidden')" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]">✕</button>
        </div>

        <div class="space-y-3 text-xs">
            <p id="detail-uraian" class="text-[#3B5246] leading-relaxed bg-[#F7F4ED] p-3.5 rounded-2xl border border-white/80"></p>
            <div class="grid grid-cols-2 gap-3">
                <div class="clay-item-card p-3">
                    <span class="block text-[10px] font-bold text-[#6A7F73] uppercase">Pelapor</span>
                    <span id="detail-pelapor" class="font-extrabold text-[#122A1E] mt-0.5 block"></span>
                </div>
                <div class="clay-item-card p-3">
                    <span class="block text-[10px] font-bold text-[#6A7F73] uppercase">Kategori</span>
                    <span id="detail-kategori" class="font-extrabold text-[#122A1E] mt-0.5 block"></span>
                </div>
                <div class="clay-item-card p-3">
                    <span class="block text-[10px] font-bold text-[#6A7F73] uppercase">Lokasi</span>
                    <span id="detail-lokasi" class="font-extrabold text-[#122A1E] mt-0.5 block"></span>
                </div>
                <div class="clay-item-card p-3">
                    <span class="block text-[10px] font-bold text-[#6A7F73] uppercase">Urgensi / Dampak</span>
                    <span id="detail-urgensi" class="font-extrabold text-[#122A1E] mt-0.5 block"></span>
                </div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-[#60776C] pt-1">
                <span id="detail-tanggal"></span>
                <span id="detail-status" class="font-extrabold text-[#1B4332]"></span>
            </div>
        </div>
    </div>
</div>

<!-- Modal Verifikasi Laporan -->
<div id="verifikasi-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#E3DDD1]">
            <div>
                <span id="modal-lap-kode" class="text-[11px] font-mono font-black text-[#245640]">LAP-...</span>
                <h3 id="modal-lap-judul" class="text-base font-black text-[#122A1E] mt-0.5">Verifikasi Laporan</h3>
            </div>
            <button type="button" onclick="closeVerifikasiModal()" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]">✕</button>
        </div>

        <form id="verifikasi-form" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Keputusan Verifikasi</label>
                <div class="grid grid-cols-2 gap-2.5">
                    <label class="clay-item-card p-3 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="aksi" value="terima" checked onchange="toggleTindakanKasus(true)" class="text-[#1B4332]">
                        <span class="text-xs font-bold text-[#166534]">Terima &amp; Verifikasi</span>
                    </label>
                    <label class="clay-item-card p-3 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="aksi" value="tolak" onchange="toggleTindakanKasus(false)" class="text-[#B91C1C]">
                        <span class="text-xs font-bold text-[#B91C1C]">Tolak Laporan</span>
                    </label>
                </div>
            </div>

            <div id="tindakan-kasus-wrap" class="space-y-3">
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Tindak Lanjut Kasus</label>
                    <input type="hidden" name="tindakan_kasus" id="tindakan_kasus_input" value="buat_kasus" onchange="toggleGabungKasusSelect()">
                    <div class="relative">
                        <button type="button"
                                onclick="toggleClayFilter('verifikasi-tindakan-menu', event)"
                                class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-2xl">
                            <span id="verifikasi-tindakan-label">Buat Kasus Baru Otomatis dari Laporan Ini</span>
                            <svg id="verifikasi-tindakan-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="verifikasi-tindakan-menu"
                             data-clay-dropdown
                             data-clay-chevron="verifikasi-tindakan-chevron"
                             class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] space-y-1">
                            @foreach ([
                                'buat_kasus' => 'Buat Kasus Baru Otomatis dari Laporan Ini',
                                'gabung_kasus' => 'Gabungkan ke Kasus Aktif yang Sudah Ada',
                                'tanpa_kasus' => 'Verifikasi Saja (Tautkan Nanti)',
                            ] as $tKey => $tLabel)
                                <button type="button"
                                        data-value="{{ $tKey }}"
                                        onclick="selectClayFormOption('tindakan_kasus_input', 'verifikasi-tindakan-label', 'verifikasi-tindakan-menu', '{{ $tKey }}', '{{ $tLabel }}')"
                                        class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left {{ $tKey === 'buat_kasus' ? 'is-selected' : '' }}">
                                    <span>{{ $tLabel }}</span>
                                    <span data-check class="text-[#1B4332] {{ $tKey === 'buat_kasus' ? '' : 'hidden' }}">✓</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div id="gabung-kasus-select-wrap" class="hidden">
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Pilih Kasus Aktif</label>
                    <input type="hidden" name="kasus_id" id="verifikasi-kasus-id-input" value="">
                    <div class="relative">
                        <button type="button"
                                onclick="toggleClayFilter('verifikasi-kasus-id-menu', event)"
                                class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-2xl">
                            <span id="verifikasi-kasus-id-label">-- Pilih Kasus --</span>
                            <svg id="verifikasi-kasus-id-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="verifikasi-kasus-id-menu"
                             data-clay-dropdown
                             data-clay-chevron="verifikasi-kasus-id-chevron"
                             class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] max-h-48 overflow-y-auto space-y-1">
                            @forelse ($kasusAktifList as $k)
                                <button type="button"
                                        data-value="{{ $k->id }}"
                                        onclick="selectClayFormOption('verifikasi-kasus-id-input', 'verifikasi-kasus-id-label', 'verifikasi-kasus-id-menu', '{{ $k->id }}', @js($k->kode . ' — ' . $k->judul))"
                                        class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left">
                                    <span class="truncate">{{ $k->kode }} — {{ $k->judul }}</span>
                                    <span data-check class="text-[#1B4332] hidden">✓</span>
                                </button>
                            @empty
                                <div class="px-3 py-2 text-xs text-[#6A7F73]">Belum ada kasus aktif</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Catatan Ketua RT (Opsional)</label>
                <textarea name="catatan" rows="3" placeholder="Tuliskan catatan verifikasi atau alasan penolakan..."
                          class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-3 text-xs font-medium text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30 resize-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeVerifikasiModal()" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B]">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm">Simpan Keputusan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openDetailModal(data) {
        document.getElementById('detail-kode').textContent = data.kode;
        document.getElementById('detail-judul').textContent = data.judul;
        document.getElementById('detail-uraian').textContent = data.uraian;
        document.getElementById('detail-pelapor').textContent = data.pelapor;
        document.getElementById('detail-kategori').textContent = data.kategori;
        document.getElementById('detail-lokasi').textContent = data.lokasi;
        document.getElementById('detail-urgensi').textContent = data.urgensi + ' / ' + data.dampak;
        document.getElementById('detail-tanggal').textContent = data.tanggal;
        document.getElementById('detail-status').textContent = data.status;
        document.getElementById('detail-modal').classList.remove('hidden');
    }

    function openVerifikasiModal(id, kode, judul) {
        document.getElementById('modal-lap-kode').textContent = kode;
        document.getElementById('modal-lap-judul').textContent = judul;
        document.getElementById('verifikasi-form').action = '/admin-rt/laporan/' + id + '/verifikasi';
        document.getElementById('verifikasi-modal').classList.remove('hidden');
    }

    function closeVerifikasiModal() {
        document.getElementById('verifikasi-modal').classList.add('hidden');
    }

    function toggleTindakanKasus(show) {
        document.getElementById('tindakan-kasus-wrap').classList.toggle('hidden', !show);
    }

    function toggleGabungKasusSelect() {
        const val = document.getElementById('tindakan_kasus_input').value;
        document.getElementById('gabung-kasus-select-wrap').classList.toggle('hidden', val !== 'gabung_kasus');
    }
</script>
@endpush
@endsection
