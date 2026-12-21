@extends('layouts.admin-rt')

@section('header-title', 'Peta Lingkungan')
@section('search-action', route('admin-rt.peta.index'))
@section('search-placeholder', 'Cari laporan atau lokasi...')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" crossorigin="" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" crossorigin="" />
    <style>
        #leaflet-map .leaflet-tile-pane {
            filter: sepia(0.08) saturate(0.94) brightness(1.01);
        }
        .tuntas-pin-wrapper {
            background: transparent;
            border: none;
        }
        .tuntas-cluster-badge {
            width: 38px;
            height: 38px;
            border-radius: 9999px;
            background: linear-gradient(145deg, #2D6A4F, #1B4332);
            color: #fff;
            font-weight: 800;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #fff;
            box-shadow: 0 6px 14px rgba(27, 67, 50, 0.35);
        }
    </style>
@endpush

@section('admin-rt-content')
@php
    $selectedKatObj = $activeKategori !== 'semua' ? $kategoris->firstWhere('id', $activeKategori) : null;
    $activeKategoriLabel = $selectedKatObj?->nama ?? 'Semua Kategori';

    $statusLabels = [
        'semua' => 'Semua Status',
        'menunggu' => 'Menunggu Verifikasi',
        'diproses' => 'Sedang Ditangani',
        'konfirmasi' => 'Menunggu Konfirmasi',
    ];
    $activeStatusLabel = $statusLabels[$activeStatus] ?? 'Semua Status';
    $kategoriCounts = collect($mapMarkers)->countBy('kategori_id');
@endphp

<div class="space-y-5">

    <!-- ================= TOP BAR: SUBTITLE + MODE SWITCHER + FILTERS ================= -->
    <section class="flex flex-col xl:flex-row xl:items-center justify-between gap-3.5">
        <p class="text-xs sm:text-sm text-[#4E6457] leading-relaxed">
            Pantau sebaran laporan warga RT {{ $rtNomor }} dan analisis titik rawan di peta geografis nyata.
        </p>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <!-- Mode Switcher: Lokasi Laporan vs Titik Rawan (60 Hari) -->
            <div class="clay-sunken-note p-1 inline-flex items-center gap-1 rounded-2xl">
                <a href="{{ route('admin-rt.peta.index', array_filter(['mode' => 'lokasi', 'kategori' => $activeKategori !== 'semua' ? $activeKategori : null, 'status' => $activeStatus !== 'semua' ? $activeStatus : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all {{ ($mode ?? 'lokasi') === 'lokasi' ? 'clay-nav-active shadow-xs' : 'text-[#44594D] hover:text-[#122A1E]' }}">
                    Lokasi Laporan
                </a>
                <a href="{{ route('admin-rt.peta.index', array_filter(['mode' => 'titik_rawan', 'kategori' => $activeKategori !== 'semua' ? $activeKategori : null, 'status' => $activeStatus !== 'semua' ? $activeStatus : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all inline-flex items-center gap-1.5 {{ ($mode ?? 'lokasi') === 'titik_rawan' ? 'clay-nav-active shadow-xs' : 'text-[#44594D] hover:text-[#122A1E]' }}">
                    <span>Titik Rawan</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-extrabold {{ ($mode ?? 'lokasi') === 'titik_rawan' ? 'bg-white/20 text-white' : 'bg-[#EFECE5] text-[#60776C]' }}">Analisis 60h</span>
                </a>
            </div>

            <!-- Custom Dropdown: Kategori -->
            <div class="relative">
                <button type="button"
                        onclick="toggleClayFilter('peta-rt-kategori-menu', event)"
                        class="clay-select-trigger px-3.5 py-2 flex items-center gap-2 text-xs font-bold text-[#142D21]">
                    @if ($selectedKatObj)
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $selectedKatObj->warna_peta ?? '#2D6A4F' }}"></span>
                    @endif
                    <span>{{ $activeKategoriLabel }}</span>
                    <svg id="peta-rt-kategori-chevron" class="w-3.5 h-3.5 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div id="peta-rt-kategori-menu"
                     data-clay-dropdown
                     data-clay-chevron="peta-rt-kategori-chevron"
                     class="clay-dropdown-panel hidden absolute left-0 sm:left-auto sm:right-0 mt-2 w-56 max-w-[calc(100vw-1.5rem)] p-2 z-[1050] space-y-1">
                    <a href="{{ route('admin-rt.peta.index', array_filter(['mode' => ($mode ?? 'lokasi') !== 'lokasi' ? $mode : null, 'status' => $activeStatus !== 'semua' ? $activeStatus : null, 'q' => $search !== '' ? $search : null])) }}"
                       class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-bold text-[#142D21] {{ $activeKategori === 'semua' ? 'is-selected' : '' }}">
                        <span>Semua Kategori</span>
                        @if ($activeKategori === 'semua')
                            <span class="text-[#1B4332]">✓</span>
                        @endif
                    </a>
                    @foreach ($kategoris as $kat)
                        <a href="{{ route('admin-rt.peta.index', array_filter(['mode' => ($mode ?? 'lokasi') !== 'lokasi' ? $mode : null, 'kategori' => $kat->id, 'status' => $activeStatus !== 'semua' ? $activeStatus : null, 'q' => $search !== '' ? $search : null])) }}"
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
                        onclick="toggleClayFilter('peta-rt-status-menu', event)"
                        class="clay-select-trigger px-3.5 py-2 flex items-center gap-2 text-xs font-bold text-[#142D21]">
                    <span>{{ $activeStatusLabel }}</span>
                    <svg id="peta-rt-status-chevron" class="w-3.5 h-3.5 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div id="peta-rt-status-menu"
                     data-clay-dropdown
                     data-clay-chevron="peta-rt-status-chevron"
                     class="clay-dropdown-panel hidden absolute right-0 mt-2 w-52 max-w-[calc(100vw-1.5rem)] p-2 z-[1050] space-y-1">
                    @foreach ($statusLabels as $sKey => $sLabel)
                        <a href="{{ route('admin-rt.peta.index', array_filter(['mode' => ($mode ?? 'lokasi') !== 'lokasi' ? $mode : null, 'kategori' => $activeKategori !== 'semua' ? $activeKategori : null, 'status' => $sKey !== 'semua' ? $sKey : null, 'q' => $search !== '' ? $search : null])) }}"
                           class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] {{ $activeStatus === $sKey ? 'is-selected' : '' }}">
                            <span>{{ $sLabel }}</span>
                            @if ($activeStatus === $sKey)
                                <span class="text-[#1B4332]">✓</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- ================= MAIN REAL-WORLD MAP & SIDE LIST CLAY PANEL ================= -->
    <section class="clay-card-content p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3.5 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    KELURAHAN {{ strtoupper($kelurahan ?? 'Sukamaju') }} • OPENSTREETMAP REAL-TIME
                </span>
                <div class="flex items-center gap-2.5 mt-0.5">
                    <h3 class="text-base sm:text-lg font-black text-[#122A1E]">
                        {{ ($mode ?? 'lokasi') === 'titik_rawan' ? 'Titik Rawan RT ' . $rtNomor : 'Sebaran Laporan RT ' . $rtNomor }}
                    </h3>
                    <span class="neu-pill-tag px-2.5 py-0.5 text-[11px] font-extrabold text-[#1B4332]">
                        {{ count($mapMarkers) }} titik
                    </span>
                </div>
            </div>

            @if ($activeKategori !== 'semua' || $activeStatus !== 'semua' || $search !== '')
                <a href="{{ route('admin-rt.peta.index', ($mode ?? 'lokasi') !== 'lokasi' ? ['mode' => $mode] : []) }}"
                   class="clay-pill px-3.5 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-bold text-[#1B4332] self-start sm:self-auto">
                    <span>Reset Filter</span>
                    <span>✕</span>
                </a>
            @endif
        </div>

        <!-- 2-Column Split: Map + Side List -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

            <!-- Left Column: Real OpenStreetMap Leaflet Viewport -->
            <div class="lg:col-span-7 xl:col-span-8 flex flex-col">
                <div class="relative isolate z-0 w-full h-[430px] sm:h-[490px] xl:h-[530px] rounded-3xl border-2 border-white/90 shadow-inner overflow-hidden bg-[#EAE5DB]">
                    <div id="leaflet-map" class="w-full h-full z-10"></div>

                    <!-- Floating Selected Marker Card -->
                    <div id="map-selected-card"
                         class="hidden absolute top-14 left-3 right-3 sm:top-3 sm:right-auto sm:w-80 z-[500] clay-dropdown-panel p-3 sm:p-3.5 space-y-2 overflow-hidden">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span id="selected-pin-kode" class="text-[10px] font-black font-mono text-[#1E3A2B] bg-[#EFECE5] px-2 py-0.5 rounded-md"></span>
                                <span id="selected-pin-status" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold"></span>
                            </div>
                            <button type="button"
                                    onclick="clearSelectedMarker()"
                                    class="text-xs font-bold text-[#6A7F73] hover:text-[#122A1E] px-1 cursor-pointer"
                                    aria-label="Tutup kartu titik">
                                ✕
                            </button>
                        </div>

                        <h4 id="selected-pin-judul" class="text-xs sm:text-sm font-extrabold text-[#122A1E] leading-snug line-clamp-2"></h4>
                        <p id="selected-pin-lokasi" class="text-[11px] text-[#52645B] truncate"></p>

                        <div class="flex items-center justify-between gap-2 text-[10px]">
                            <span id="selected-pin-gps-badge" class="font-semibold text-[#2D6A4F]"></span>
                            <span id="selected-pin-waktu" class="font-medium text-[#6A7F73]"></span>
                        </div>

                        <div class="pt-1.5 border-t border-[#E3DDD1] grid grid-cols-2 sm:flex sm:items-center sm:justify-between gap-2">
                            <a id="selected-pin-gmaps-link"
                               href="https://www.google.com/maps"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="clay-pill w-full sm:w-auto justify-center px-2.5 sm:px-3 py-1.5 text-[10.5px] sm:text-[11px] font-bold text-[#1B4332] inline-flex items-center gap-1 whitespace-nowrap">
                                <span>Google Maps</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                            <button type="button"
                                    id="selected-pin-detail-btn"
                                    class="clay-btn-green w-full sm:w-auto justify-center px-2.5 sm:px-3.5 py-1.5 text-[10.5px] sm:text-[11px] font-bold text-white cursor-pointer inline-flex items-center gap-1 whitespace-nowrap">
                                Detail Laporan →
                            </button>
                        </div>
                    </div>

                    <!-- Floating Layer Switcher (Top-Right: Peta / Satelit) -->
                    <div class="absolute top-3 right-3 z-[490] clay-sunken-note p-1 inline-flex items-center gap-1 rounded-2xl shadow-md bg-[#EAE5DB]/95 backdrop-blur-xs">
                        <button type="button"
                                id="btn-layer-peta"
                                onclick="switchMapLayer('peta')"
                                class="px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all cursor-pointer clay-nav-active shadow-xs">
                            Peta
                        </button>
                        <button type="button"
                                id="btn-layer-satelit"
                                onclick="switchMapLayer('satelit')"
                                class="px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all cursor-pointer text-[#44594D] hover:text-[#122A1E]">
                            Satelit
                        </button>
                    </div>

                    <!-- Custom Clay Controls (Bottom-Right: GPS, Zoom+, Zoom-, Fit Bounds) -->
                    <div class="absolute bottom-7 right-3 z-[500] flex flex-col gap-1.5">
                        <button type="button"
                                onclick="centerOnUserGps()"
                                class="clay-pill w-9 h-9 flex items-center justify-center text-[#1B4332] cursor-pointer"
                                title="Pusatkan ke Lokasi Saya (GPS)"
                                aria-label="Pusatkan ke Lokasi Saya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v3m0 14v3m10-10h-3M5 12H2"/>
                            </svg>
                        </button>
                        <button type="button"
                                onclick="zoomLeaflet(1)"
                                class="clay-pill w-9 h-9 flex items-center justify-center text-sm font-black text-[#1B4332] cursor-pointer"
                                title="Perbesar peta"
                                aria-label="Perbesar peta">
                            +
                        </button>
                        <button type="button"
                                onclick="zoomLeaflet(-1)"
                                class="clay-pill w-9 h-9 flex items-center justify-center text-sm font-black text-[#1B4332] cursor-pointer"
                                title="Perkecil peta"
                                aria-label="Perkecil peta">
                            −
                        </button>
                        <button type="button"
                                onclick="resetLeafletView()"
                                class="clay-pill w-9 h-9 flex items-center justify-center text-xs font-black text-[#1B4332] cursor-pointer"
                                title="Tampilkan semua titik"
                                aria-label="Tampilkan semua titik">
                            ↻
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Synchronized Scrollable Report List -->
            <div class="lg:col-span-5 xl:col-span-4 flex flex-col h-[430px] sm:h-[490px] xl:h-[530px] bg-[#FAF8F4]/70 rounded-3xl p-4 border border-white/80 shadow-inner">
                <div class="pb-3 border-b border-[#E3DDD1] shrink-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        LAPORAN DI WILAYAH ANDA
                    </span>
                    <h4 class="text-sm sm:text-base font-black text-[#122A1E] mt-0.5">
                        {{ count($mapMarkers) }} laporan ditemukan
                    </h4>
                </div>

                @if (count($mapMarkers) > 0)
                    <div class="flex-1 overflow-y-auto py-3 space-y-2.5 pr-1 custom-scrollbar min-h-0" id="peta-side-list">
                        @foreach ($mapMarkers as $marker)
                            <div data-side-card
                                 data-marker-id="{{ $marker['id'] }}"
                                 onclick="selectMapMarker('{{ $marker['id'] }}', event)"
                                 class="clay-item-card p-3 cursor-pointer transition-all">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $marker['warna'] }}"></span>
                                        <span class="text-[10px] font-black font-mono text-[#1E3A2B] truncate">{{ $marker['kode'] }}</span>
                                    </div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold {{ $marker['status_badge']['bg'] }} {{ $marker['status_badge']['text'] }} shrink-0">
                                        <span>{{ $marker['status'] }}</span>
                                    </span>
                                </div>

                                <h5 class="text-xs font-extrabold text-[#122A1E] leading-snug line-clamp-1">
                                    {{ $marker['judul'] }}
                                </h5>

                                <div class="flex items-center justify-between gap-2 mt-1.5 text-[10px] text-[#60776C]">
                                    <span class="truncate">{{ $marker['lokasi'] }}</span>
                                    <span class="shrink-0 font-medium">{{ $marker['waktu'] }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center text-center px-3">
                        <div class="clay-icon-mint w-12 h-12 flex items-center justify-center text-[#558269] mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                            </svg>
                        </div>
                        <h5 class="text-xs sm:text-sm font-extrabold text-[#153425]">
                            Tidak ada data yang sesuai
                        </h5>
                        <p class="text-[11px] text-[#6B8074] mt-1 max-w-xs">
                            Coba kata kunci lain atau sesuaikan filter kategori dan status.
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Bottom Interactive Category Legend -->
        <div class="pt-3 border-t border-[#E3DDD1] flex flex-col sm:flex-row sm:flex-wrap sm:items-center justify-between gap-2.5">
            <div class="w-full sm:w-auto flex sm:flex-wrap items-center gap-2 overflow-x-auto no-scrollbar pb-0.5 sm:pb-0">
                @foreach ($kategoris as $kat)
                    @php
                        $katCount = $kategoriCounts->get($kat->id, 0);
                        $isLegendActive = $activeKategori === $kat->id;
                    @endphp
                    <a href="{{ route('admin-rt.peta.index', array_filter(['mode' => ($mode ?? 'lokasi') !== 'lokasi' ? $mode : null, 'kategori' => $isLegendActive ? null : $kat->id, 'status' => $activeStatus !== 'semua' ? $activeStatus : null, 'q' => $search !== '' ? $search : null])) }}"
                       class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-all {{ $isLegendActive ? 'clay-nav-active shadow-xs' : 'neu-pill-tag text-[#30483C]' }}">
                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $kat->warna_peta ?? '#2D6A4F' }}"></span>
                        <span>{{ $kat->nama }}</span>
                        <span class="opacity-70">({{ $katCount }})</span>
                    </a>
                @endforeach
            </div>
            <span class="text-[10px] text-[#6A7F73] font-medium">
                Klik titik di peta atau item di sebelah kanan untuk meninjau detail
            </span>
        </div>
    </section>
</div>

<!-- Modal Detail Laporan -->
<div id="peta-detail-modal"
     class="fixed inset-0 z-[1200] hidden items-center justify-center p-3 sm:p-6 bg-[#122A1E]/45 backdrop-blur-xs"
     onclick="if (event.target === this) { this.classList.add('hidden'); this.classList.remove('flex'); }">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#E3DDD1]">
            <div>
                <span id="peta-modal-kode" class="text-[11px] font-mono font-black text-[#245640]">LAP-...</span>
                <h3 id="peta-modal-judul" class="text-base font-black text-[#122A1E] mt-0.5">Detail Laporan</h3>
                <p id="peta-modal-tanggal" class="text-[11px] text-[#60776C] mt-0.5"></p>
            </div>
            <button type="button" onclick="document.getElementById('peta-detail-modal').classList.add('hidden'); document.getElementById('peta-detail-modal').classList.remove('flex');" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div class="clay-sunken-note p-3">
                    <span class="block text-[10px] font-extrabold uppercase text-[#63796E]">Pelapor</span>
                    <span id="peta-modal-pelapor" class="block font-bold text-[#142D21] mt-0.5"></span>
                </div>
                <div class="clay-sunken-note p-3">
                    <span class="block text-[10px] font-extrabold uppercase text-[#63796E]">Kategori</span>
                    <span id="peta-modal-kategori" class="block font-bold text-[#142D21] mt-0.5"></span>
                </div>
                <div class="clay-sunken-note p-3">
                    <span class="block text-[10px] font-extrabold uppercase text-[#63796E]">Urgensi</span>
                    <span id="peta-modal-urgensi" class="block font-bold text-[#142D21] mt-0.5"></span>
                </div>
            </div>
            <div class="clay-sunken-note p-3">
                <span class="block text-[10px] font-extrabold uppercase text-[#63796E]">Lokasi</span>
                <span id="peta-modal-lokasi" class="block font-bold text-[#142D21] mt-0.5"></span>
            </div>
            <div>
                <span class="block text-[10px] font-extrabold uppercase text-[#63796E] mb-1">Uraian</span>
                <p id="peta-modal-uraian" class="text-[#30483C] leading-relaxed"></p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" crossorigin=""></script>
<script>
    (function () {
        const markersList = @json($mapMarkers ?? []);
        const defaultLat = {{ $defaultLat }};
        const defaultLng = {{ $defaultLng }};
        const isTitikRawanMode = @json(($mode ?? 'lokasi') === 'titik_rawan');

        const markerMap = {};
        const leafletMarkers = {};
        let clusterGroup = null;
        let userGpsMarker = null;

        markersList.forEach(function (m) {
            markerMap[m.id] = m;
        });

        let map = null;
        let boundsGroup = null;
        let roadBasemapLayer = null;
        let satelliteBasemapLayer = null;
        let satelliteLabelsLayer = null;

        function buildPinHtml(marker, isSelected) {
            const scaleClass = isSelected ? 'scale-125 ring-4 ring-[#1B4332]/40' : '';
            const pulse = marker.is_priority
                ? '<span class="absolute inset-0 -m-1.5 rounded-full animate-ping opacity-35" style="background-color:' + marker.warna + '"></span>'
                : '';

            return '<div class="relative flex items-center justify-center w-8 h-8">' +
                pulse +
                '<span class="relative w-7 h-7 rounded-full border-2 border-white shadow-md flex items-center justify-center transition-transform duration-200 ' + scaleClass + '" style="background-color:' + marker.warna + '">' +
                '<span class="w-2 h-2 rounded-full bg-white"></span>' +
                '</span></div>';
        }

        const mapEl = document.getElementById('leaflet-map');
        if (mapEl && typeof L !== 'undefined') {
            map = L.map('leaflet-map', {
                center: [defaultLat, defaultLng],
                zoom: 16,
                zoomControl: false
            });

            roadBasemapLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            satelliteBasemapLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: 'Tiles &copy; Esri'
            });

            satelliteLabelsLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                pane: 'overlayPane'
            });

            boundsGroup = L.featureGroup().addTo(map);
            clusterGroup = (typeof L.markerClusterGroup === 'function')
                ? L.markerClusterGroup({
                    maxClusterRadius: 42,
                    showCoverageOnHover: false,
                    spiderfyOnMaxZoom: true,
                    iconCreateFunction: function (cluster) {
                        return L.divIcon({
                            html: '<div class="tuntas-cluster-badge">' + cluster.getChildCount() + '</div>',
                            className: 'tuntas-pin-wrapper',
                            iconSize: [38, 38]
                        });
                    }
                }).addTo(boundsGroup)
                : boundsGroup;

            markersList.forEach(function (marker) {
                const icon = L.divIcon({
                    className: 'tuntas-pin-wrapper',
                    html: buildPinHtml(marker, false),
                    iconSize: [32, 32],
                    iconAnchor: [16, 16]
                });

                const lMarker = L.marker([marker.lat, marker.lng], { icon: icon })
                    .bindTooltip(marker.kode + ' • ' + marker.judul, {
                        direction: 'top',
                        offset: [0, -14]
                    });

                lMarker.on('click', function () {
                    selectMapMarker(marker.id);
                });

                lMarker.addTo(clusterGroup);
                leafletMarkers[marker.id] = lMarker;

                if (isTitikRawanMode) {
                    L.circle([marker.lat, marker.lng], {
                        color: '#D97706',
                        fillColor: '#F59E0B',
                        fillOpacity: 0.2,
                        weight: 1.5,
                        radius: 45
                    }).addTo(boundsGroup);
                }
            });

            if (markersList.length > 0 && boundsGroup.getBounds().isValid()) {
                map.fitBounds(boundsGroup.getBounds().pad(0.22), { maxZoom: 17 });
            }
        }

        window.switchMapLayer = function (mode) {
            if (!map) return;
            const btnPeta = document.getElementById('btn-layer-peta');
            const btnSat = document.getElementById('btn-layer-satelit');

            if (mode === 'satelit') {
                if (map.hasLayer(roadBasemapLayer)) map.removeLayer(roadBasemapLayer);
                if (!map.hasLayer(satelliteBasemapLayer)) map.addLayer(satelliteBasemapLayer);
                if (!map.hasLayer(satelliteLabelsLayer)) map.addLayer(satelliteLabelsLayer);
                btnSat.className = 'px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all cursor-pointer clay-nav-active shadow-xs';
                btnPeta.className = 'px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all cursor-pointer text-[#44594D] hover:text-[#122A1E]';
            } else {
                if (map.hasLayer(satelliteBasemapLayer)) map.removeLayer(satelliteBasemapLayer);
                if (map.hasLayer(satelliteLabelsLayer)) map.removeLayer(satelliteLabelsLayer);
                if (!map.hasLayer(roadBasemapLayer)) map.addLayer(roadBasemapLayer);
                btnPeta.className = 'px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all cursor-pointer clay-nav-active shadow-xs';
                btnSat.className = 'px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all cursor-pointer text-[#44594D] hover:text-[#122A1E]';
            }
        };

        window.zoomLeaflet = function (delta) {
            if (!map) return;
            map.setZoom(map.getZoom() + delta);
        };

        window.resetLeafletView = function () {
            if (!map) return;
            if (boundsGroup && markersList.length > 0 && boundsGroup.getBounds().isValid()) {
                map.fitBounds(boundsGroup.getBounds().pad(0.22), { maxZoom: 17 });
            } else {
                map.setView([defaultLat, defaultLng], 16);
            }
        };

        window.centerOnUserGps = function () {
            if (!map || !navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(function (pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                if (userGpsMarker) map.removeLayer(userGpsMarker);
                userGpsMarker = L.circleMarker([lat, lng], {
                    radius: 8,
                    fillColor: '#1D4ED8',
                    color: '#ffffff',
                    weight: 3,
                    opacity: 1,
                    fillOpacity: 1
                }).addTo(map).bindPopup('Lokasi Anda Saat Ini');
                map.flyTo([lat, lng], 17, { duration: 0.6 });
            });
        };

        window.selectMapMarker = function (markerId, event) {
            if (event) event.stopPropagation();
            const marker = markerMap[markerId];
            if (!marker) return;

            Object.keys(leafletMarkers).forEach(function (id) {
                const m = markerMap[id];
                if (m && leafletMarkers[id]) {
                    leafletMarkers[id].setIcon(L.divIcon({
                        className: 'tuntas-pin-wrapper',
                        html: buildPinHtml(m, id === markerId),
                        iconSize: [32, 32],
                        iconAnchor: [16, 16]
                    }));
                }
            });

            document.querySelectorAll('[data-side-card]').forEach(function (el) {
                const active = el.getAttribute('data-marker-id') === markerId;
                el.classList.toggle('ring-2', active);
                el.classList.toggle('ring-[#1B4332]', active);
                if (active) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });

            if (map && leafletMarkers[markerId]) {
                if (clusterGroup && typeof clusterGroup.zoomToShowLayer === 'function') {
                    clusterGroup.zoomToShowLayer(leafletMarkers[markerId], function () {
                        map.flyTo([marker.lat, marker.lng], 18, { duration: 0.5 });
                    });
                } else {
                    map.flyTo([marker.lat, marker.lng], 18, { duration: 0.5 });
                }
            }

            const card = document.getElementById('map-selected-card');
            document.getElementById('selected-pin-kode').textContent = marker.kode;
            const statusEl = document.getElementById('selected-pin-status');
            statusEl.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold ' + marker.status_badge.bg + ' ' + marker.status_badge.text;
            statusEl.textContent = marker.status;
            document.getElementById('selected-pin-judul').textContent = marker.judul;
            document.getElementById('selected-pin-lokasi').textContent = marker.lokasi;
            document.getElementById('selected-pin-gps-badge').textContent = marker.has_exact_gps ? 'Koordinat GPS Akurat' : 'Koordinat Area RT';
            document.getElementById('selected-pin-waktu').textContent = marker.waktu;
            document.getElementById('selected-pin-gmaps-link').href = 'https://www.google.com/maps?q=' + marker.lat + ',' + marker.lng;

            document.getElementById('selected-pin-detail-btn').onclick = function () {
                document.getElementById('peta-modal-kode').textContent = marker.kode;
                document.getElementById('peta-modal-judul').textContent = marker.judul;
                document.getElementById('peta-modal-tanggal').textContent = marker.tanggal;
                document.getElementById('peta-modal-pelapor').textContent = marker.pelapor;
                document.getElementById('peta-modal-kategori').textContent = marker.kategori;
                document.getElementById('peta-modal-urgensi').textContent = marker.urgensi + ' / ' + marker.dampak;
                document.getElementById('peta-modal-lokasi').textContent = marker.lokasi + (marker.blok ? ' (' + marker.blok + ')' : '');
                document.getElementById('peta-modal-uraian').textContent = marker.uraian;

                const modal = document.getElementById('peta-detail-modal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            card.classList.remove('hidden');
        };

        window.clearSelectedMarker = function () {
            document.getElementById('map-selected-card').classList.add('hidden');
            document.querySelectorAll('[data-side-card]').forEach(function (el) {
                el.classList.remove('ring-2', 'ring-[#1B4332]');
            });
        };
    })();
</script>
@endpush
